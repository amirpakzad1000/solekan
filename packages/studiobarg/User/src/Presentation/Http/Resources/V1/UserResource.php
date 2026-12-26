<?php

declare(strict_types=1);

namespace Studiobarg\User\Presentation\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * API Resource: User (V1)
 */
final class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $this->resource;

        return [
            'id'                 => $user->id ?? null,
            'name'               => $user->name ?? null,
            'email'              => $user->email ?? null,
            'mobile'             => $user->mobile ?? null,
            'username'           => $user->username ?? null,
            'status'             => $user->status ?? null,
            'is_active'          => $user->is_active ?? null,
            'mobile_verified_at' => isset($user->mobile_verified_at) && method_exists($user->mobile_verified_at, 'toIso8601String')
                ? $user->mobile_verified_at->toIso8601String()
                : null,
            'email_verified_at'  => isset($user->email_verified_at) && method_exists($user->email_verified_at, 'toIso8601String')
                ? $user->email_verified_at->toIso8601String()
                : null,
            'created_at'         => isset($user->created_at) && method_exists($user->created_at, 'toIso8601String')
                ? $user->created_at->toIso8601String()
                : null,
            'updated_at'         => isset($user->updated_at) && method_exists($user->updated_at, 'toIso8601String')
                ? $user->updated_at->toIso8601String()
                : null,
        ];
    }
}
