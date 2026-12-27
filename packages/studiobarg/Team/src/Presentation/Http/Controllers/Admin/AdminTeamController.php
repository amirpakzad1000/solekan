<?php

declare(strict_types=1);

namespace Studiobarg\Team\Presentation\Http\Controllers\Admin;

use Illuminate\Routing\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Studiobarg\Team\Application\Commands\CreateTeamMemberCommand;
use Studiobarg\Team\Application\Commands\DeleteTeamMemberCommand;
use Studiobarg\Team\Application\Commands\ForceDeleteTeamMemberCommand;
use Studiobarg\Team\Application\Commands\RestoreTeamMemberCommand;
use Studiobarg\Team\Application\Commands\UpdateTeamMemberCommand;
use Studiobarg\Team\Application\Handlers\CreateTeamMemberHandler;
use Studiobarg\Team\Application\Handlers\DeleteTeamMemberHandler;
use Studiobarg\Team\Application\Handlers\ForceDeleteTeamMemberHandler;
use Studiobarg\Team\Application\Handlers\ListAdminTeamMembersHandler;
use Studiobarg\Team\Application\Handlers\RestoreTeamMemberHandler;
use Studiobarg\Team\Application\Handlers\UpdateTeamMemberHandler;
use Studiobarg\Team\Application\Queries\ListAdminTeamMembersQuery;
use Studiobarg\Team\Domain\Repositories\TeamMemberRepositoryInterface;
use Studiobarg\Team\Infrastructure\Models\TeamMemberModel;
use Studiobarg\Team\Presentation\Http\Requests\StoreTeamMemberRequest;
use Studiobarg\Team\Presentation\Http\Requests\UpdateTeamMemberRequest;

final class AdminTeamController extends Controller
{
    public function __construct(
        private readonly TeamMemberRepositoryInterface $repository,
        private readonly ListAdminTeamMembersHandler $listHandler,
        private readonly CreateTeamMemberHandler $createHandler,
        private readonly UpdateTeamMemberHandler $updateHandler,
        private readonly DeleteTeamMemberHandler $deleteHandler,
        private readonly RestoreTeamMemberHandler $restoreHandler,
        private readonly ForceDeleteTeamMemberHandler $forceDeleteHandler,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', TeamMemberModel::class);

        $statusParam = $request->query('is_active');
        $isActive = $statusParam === null || $statusParam === ''
            ? null
            : filter_var($statusParam, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

        $members = $this->listHandler->handle(new ListAdminTeamMembersQuery(
            search: $request->query('search') ? (string) $request->query('search') : null,
            department: $request->query('department') ? (string) $request->query('department') : null,
            isActive: $isActive,
            sortBy: (string) $request->query('sort_by', 'sort_order'),
            sortDir: (string) $request->query('sort_dir', 'asc'),
            perPage: (int) config('team.pagination.admin_per_page', 15),
        ));

        return view('team::admin.index', [
            'members' => $members,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', TeamMemberModel::class);

        return view('team::admin.create', [
            'member' => new TeamMemberModel(['is_active' => true, 'experience_years' => 1, 'sort_order' => 0]),
        ]);
    }

    public function store(StoreTeamMemberRequest $request): RedirectResponse
    {
        Gate::authorize('create', TeamMemberModel::class);

        $validated = $request->validated();

        $this->createHandler->handle(new CreateTeamMemberCommand(
            userId: $validated['user_id'] ?? null,
            department: $validated['department'] ?? null,
            experienceYears: (int) ($validated['experience_years'] ?? 0),
            email: $validated['email'] ?? null,
            phone: $validated['phone'] ?? null,
            socialLinks: (array) ($validated['social_links'] ?? []),
            isFeatured: $request->boolean('is_featured'),
            isActive: $request->boolean('is_active', true),
            sortOrder: (int) ($validated['sort_order'] ?? 0),
            translations: $request->sanitizedTranslations(),
            skills: (array) ($validated['skills'] ?? []),
            experiences: (array) ($validated['experiences'] ?? []),
            cardImage: $request->file('card_image'),
            portraitImage: $request->file('portrait_image'),
        ));

        return redirect()
            ->route('admin.team.index')
            ->with('success', __('team::team.admin.created'));
    }

    public function edit(string $id): View
    {
        $member = TeamMemberModel::query()
            ->with(['translations', 'skills', 'experiences', 'media'])
            ->findOrFail($id);

        Gate::authorize('update', $member);

        return view('team::admin.edit', [
            'member' => $member,
        ]);
    }

    public function update(UpdateTeamMemberRequest $request, string $id): RedirectResponse
    {
        $member = TeamMemberModel::query()->findOrFail($id);
        Gate::authorize('update', $member);

        $validated = $request->validated();

        $this->updateHandler->handle(new UpdateTeamMemberCommand(
            teamMemberId: (string) $member->id,
            userId: $validated['user_id'] ?? null,
            department: $validated['department'] ?? null,
            experienceYears: (int) ($validated['experience_years'] ?? 0),
            email: $validated['email'] ?? null,
            phone: $validated['phone'] ?? null,
            socialLinks: (array) ($validated['social_links'] ?? []),
            isFeatured: $request->boolean('is_featured'),
            isActive: $request->boolean('is_active', true),
            sortOrder: (int) ($validated['sort_order'] ?? 0),
            translations: $request->sanitizedTranslations(),
            skills: (array) ($validated['skills'] ?? []),
            experiences: (array) ($validated['experiences'] ?? []),
            cardImage: $request->file('card_image'),
            portraitImage: $request->file('portrait_image'),
        ));

        return redirect()
            ->route('admin.team.index')
            ->with('success', __('team::team.admin.updated'));
    }

    public function destroy(string $id): RedirectResponse
    {
        $member = TeamMemberModel::query()->findOrFail($id);
        Gate::authorize('delete', $member);

        $this->deleteHandler->handle(new DeleteTeamMemberCommand((string) $member->id));

        return redirect()
            ->route('admin.team.index')
            ->with('success', __('team::team.admin.deleted'));
    }

    public function trash(): View
    {
        Gate::authorize('viewAny', TeamMemberModel::class);

        $members = $this->repository->paginateTrashed((int) config('team.pagination.admin_per_page', 15));

        return view('team::admin.trash', [
            'members' => $members,
        ]);
    }

    public function restore(string $id): RedirectResponse
    {
        $member = TeamMemberModel::withTrashed()->findOrFail($id);
        Gate::authorize('restore', $member);

        $this->restoreHandler->handle(new RestoreTeamMemberCommand((string) $member->id));

        return redirect()
            ->route('admin.team.trash')
            ->with('success', __('team::team.admin.restored'));
    }

    public function forceDelete(string $id): RedirectResponse
    {
        $member = TeamMemberModel::withTrashed()->findOrFail($id);
        Gate::authorize('forceDelete', $member);

        $this->forceDeleteHandler->handle(new ForceDeleteTeamMemberCommand((string) $member->id));

        return redirect()
            ->route('admin.team.trash')
            ->with('success', __('team::team.admin.force_deleted'));
    }
}
