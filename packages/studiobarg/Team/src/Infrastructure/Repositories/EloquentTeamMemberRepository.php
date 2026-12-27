<?php

declare(strict_types=1);

namespace Studiobarg\Team\Infrastructure\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Studiobarg\Team\Domain\Entities\TeamMember;
use Studiobarg\Team\Domain\Repositories\TeamMemberRepositoryInterface;
use Studiobarg\Team\Infrastructure\Models\TeamMemberModel;

final class EloquentTeamMemberRepository implements TeamMemberRepositoryInterface
{
    public function findById(string $id, bool $withTrashed = false): ?TeamMember
    {
        $model = $this->findModelById($id, $withTrashed);

        return $model instanceof TeamMemberModel ? $model->toDomainEntity() : null;
    }

    public function findModelById(string $id, bool $withTrashed = false): ?object
    {
        $query = TeamMemberModel::query()->with(['translations', 'skills', 'experiences', 'media']);

        if ($withTrashed) {
            $query->withTrashed();
        }

        return $query->find($id);
    }

    public function paginateAdmin(
        ?string $search = null,
        ?string $department = null,
        ?bool $isActive = null,
        string $sortBy = 'sort_order',
        string $sortDir = 'asc',
        int $perPage = 15,
    ): LengthAwarePaginator {
        $allowedColumns = (array) config('team.allowed_sort_columns', [
            'sort_order',
            'experience_years',
            'created_at',
            'updated_at',
            'is_featured',
        ]);
        $safeSortBy = in_array($sortBy, $allowedColumns, true) ? $sortBy : 'sort_order';
        $safeSortDir = strtolower($sortDir) === 'desc' ? 'desc' : 'asc';

        $query = TeamMemberModel::query()
            ->with(['translations', 'skills', 'experiences', 'media']);

        if ($search !== null && trim($search) !== '') {
            $term = '%' . trim($search) . '%';
            $query->where(function ($q) use ($term): void {
                $q->where('email', 'like', $term)
                    ->orWhere('department', 'like', $term)
                    ->orWhereHas('translations', function ($tq) use ($term): void {
                        $tq->where('name', 'like', $term)
                            ->orWhere('position', 'like', $term)
                            ->orWhere('department_label', 'like', $term);
                    });
            });
        }

        if ($department !== null && trim($department) !== '') {
            $query->where('department', trim($department));
        }

        if ($isActive !== null) {
            $query->where('is_active', $isActive);
        }

        return $query
            ->orderBy($safeSortBy, $safeSortDir)
            ->orderBy('created_at', 'desc')
            ->paginate(max(1, min(100, $perPage)));
    }

    public function paginateTrashed(int $perPage = 15): LengthAwarePaginator
    {
        return TeamMemberModel::onlyTrashed()
            ->with(['translations', 'media'])
            ->orderByDesc('deleted_at')
            ->paginate(max(1, min(100, $perPage)));
    }

    /**
     * @return list<TeamMemberModel>
     */
    public function getActiveModels(?int $limit = null, bool $featuredOnly = false): array
    {
        $query = TeamMemberModel::query()
            ->active()
            ->with(['translations', 'skills', 'experiences', 'media'])
            ->orderBy('sort_order')
            ->orderBy('created_at');

        if ($featuredOnly) {
            $query->featured();
        }

        if ($limit !== null && $limit > 0) {
            $query->limit($limit);
        }

        return $query->get()->all();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): TeamMember
    {
        $model = TeamMemberModel::create([
            'id'               => (string) ($data['id'] ?? Str::uuid()),
            'user_id'          => $data['user_id'] ?? null,
            'department'       => $data['department'] ?? null,
            'experience_years' => (int) ($data['experience_years'] ?? 0),
            'email'            => $data['email'] ?? null,
            'phone'            => $data['phone'] ?? null,
            'social_links'     => $data['social_links'] ?? [],
            'is_featured'      => (bool) ($data['is_featured'] ?? false),
            'is_active'        => (bool) ($data['is_active'] ?? true),
            'sort_order'       => (int) ($data['sort_order'] ?? 0),
        ]);

        $this->syncRelations($model, $data);

        return $model->fresh(['translations', 'skills', 'experiences', 'media'])->toDomainEntity();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(string $id, array $data): TeamMember
    {
        $model = TeamMemberModel::query()->findOrFail($id);

        $model->update([
            'user_id'          => $data['user_id'] ?? null,
            'department'       => $data['department'] ?? null,
            'experience_years' => (int) ($data['experience_years'] ?? 0),
            'email'            => $data['email'] ?? null,
            'phone'            => $data['phone'] ?? null,
            'social_links'     => $data['social_links'] ?? [],
            'is_featured'      => (bool) ($data['is_featured'] ?? false),
            'is_active'        => (bool) ($data['is_active'] ?? true),
            'sort_order'       => (int) ($data['sort_order'] ?? 0),
        ]);

        $this->syncRelations($model, $data);

        return $model->fresh(['translations', 'skills', 'experiences', 'media'])->toDomainEntity();
    }

    public function delete(string $id): bool
    {
        $model = TeamMemberModel::query()->find($id);
        if ($model === null) {
            return false;
        }

        return (bool) $model->delete();
    }

    public function restore(string $id): bool
    {
        $model = TeamMemberModel::withTrashed()->find($id);
        if ($model === null) {
            return false;
        }

        return (bool) $model->restore();
    }

    public function forceDelete(string $id): bool
    {
        $model = TeamMemberModel::withTrashed()->find($id);
        if ($model === null) {
            return false;
        }

        return (bool) $model->forceDelete();
    }

    /**
     * @param array<string, mixed> $data
     */
    private function syncRelations(TeamMemberModel $model, array $data): void
    {
        $translations = (array) ($data['translations'] ?? []);
        foreach ($translations as $locale => $payload) {
            if (! is_string($locale) || ! is_array($payload)) {
                continue;
            }

            $name = trim((string) ($payload['name'] ?? ''));
            $position = trim((string) ($payload['position'] ?? ''));
            if ($name === '' && $position === '') {
                continue;
            }

            $model->translations()->updateOrCreate(
                ['locale' => $locale],
                [
                    'name'             => $name,
                    'position'         => $position,
                    'department_label' => $payload['department_label'] ?? null,
                    'short_bio'        => $payload['short_bio'] ?? null,
                    'bio_title'        => $payload['bio_title'] ?? null,
                    'biography'        => $payload['biography'] ?? null,
                    'skills_heading'   => $payload['skills_heading'] ?? null,
                    'skills_summary'   => $payload['skills_summary'] ?? null,
                ]
            );
        }

        if (array_key_exists('skills', $data)) {
            $model->skills()->delete();
            foreach ((array) $data['skills'] as $index => $skill) {
                if (! is_array($skill)) {
                    continue;
                }
                $titleFa = trim((string) ($skill['title_fa'] ?? ''));
                $titleEn = trim((string) ($skill['title_en'] ?? ''));
                if ($titleFa === '' && $titleEn === '') {
                    continue;
                }
                $model->skills()->create([
                    'title_fa'   => $titleFa !== '' ? $titleFa : $titleEn,
                    'title_en'   => $titleEn !== '' ? $titleEn : $titleFa,
                    'percentage' => max(0, min(100, (int) ($skill['percentage'] ?? 0))),
                    'sort_order' => (int) ($skill['sort_order'] ?? $index),
                ]);
            }
        }

        if (array_key_exists('experiences', $data)) {
            $model->experiences()->delete();
            foreach ((array) $data['experiences'] as $index => $exp) {
                if (! is_array($exp)) {
                    continue;
                }
                $companyFa = trim((string) ($exp['company_fa'] ?? ''));
                $companyEn = trim((string) ($exp['company_en'] ?? ''));
                $roleFa = trim((string) ($exp['role_fa'] ?? ''));
                $roleEn = trim((string) ($exp['role_en'] ?? ''));
                if ($companyFa === '' && $companyEn === '') {
                    continue;
                }
                $model->experiences()->create([
                    'company_fa'   => $companyFa !== '' ? $companyFa : $companyEn,
                    'company_en'   => $companyEn !== '' ? $companyEn : $companyFa,
                    'role_fa'      => $roleFa !== '' ? $roleFa : $roleEn,
                    'role_en'      => $roleEn !== '' ? $roleEn : $roleFa,
                    'period_label' => isset($exp['period_label']) && trim((string) $exp['period_label']) !== ''
                        ? trim((string) $exp['period_label'])
                        : null,
                    'sort_order'   => (int) ($exp['sort_order'] ?? $index),
                ]);
            }
        }
    }
}
