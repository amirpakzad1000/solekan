<?php

declare(strict_types=1);

namespace Studiobarg\Article\Presentation\Support;

use Illuminate\Http\Request;

/** A browser recovery key/receipt; never authorizes or persists article content. */
final class ArticleEditorRecovery
{
    public static function key(string $userId, string $scope): string
    {
        return 'studiobarg:article-recovery:v1:' . hash('sha256', $userId . '|' . $scope);
    }

    public static function receipt(Request $request, string $scope): ?array
    {
        $token = $request->input('editor_recovery_token');
        if (!is_string($token) || !preg_match('/\A[0-9a-f]{32}\z/', $token) || !$request->user()) {
            return null;
        }

        return [
            'key' => self::key((string) $request->user()->getAuthIdentifier(), $scope),
            'token' => $token,
        ];
    }
}
