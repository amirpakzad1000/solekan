<?php

declare(strict_types=1);

namespace Studiobarg\Notification\Infrastructure\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Studiobarg\Notification\Domain\Contracts\RecipientResolverInterface;
use Studiobarg\Notification\Domain\ValueObjects\Recipient;

final class ConfigAuthenticatableRecipientResolver implements RecipientResolverInterface
{
    private function providerName(): ?string
    {
        return config('notification.recipient_provider') ?: config('auth.guards.' . config('auth.defaults.guard', 'web') . '.provider');
    }

    public function resolve(string $recipientId): ?Recipient
    {
        $name = $this->providerName();
        $user = $name ? Auth::createUserProvider($name)?->retrieveById($recipientId) : null;

        return $user === null ? null : new Recipient(
            userId: (string) $user->getAuthIdentifier(),
            email: $this->email($user),
            mobile: $this->mobile($user),
        );
    }

    public function allRecipients(int $limit = 100): array
    {
        $config = config('auth.providers.' . $this->providerName(), []);
        $limit = max(1, min(100, $limit));
        $model = $config['model'] ?? null;

        if (($config['driver'] ?? null) === 'eloquent' && is_string($model) && is_subclass_of($model, Model::class)) {
            $users = $model::query()->limit($limit)->get();
        } elseif (($config['driver'] ?? null) === 'database' && isset($config['table'])) {
            $users = DB::table($config['table'])->limit($limit)->get();
        } else {
            return [];
        }

        return $users->map(fn ($user) => [
            'id' => (string) ($user instanceof Authenticatable ? $user->getAuthIdentifier() : ($user->id ?? '')),
            'name' => (string) ($user->name ?? ''),
            'email' => $this->email($user),
            'mobile' => $this->mobile($user),
        ])->all();
    }

    private function email(object $user): ?string
    {
        $email = $user->email ?? null;
        return is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
    }

    private function mobile(object $user): ?string
    {
        $mobile = $user->mobile ?? null;
        return is_string($mobile) && preg_match('/^\+?[0-9]{8,15}$/', $mobile) ? $mobile : null;
    }
}
