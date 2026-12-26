<?php

declare(strict_types=1);

namespace Studiobarg\Article\Presentation\Http\ViewComposers;

use Illuminate\View\View;

/**
 * View Composer for Article Authors
 * 
 * Provides authors data to views that need it.
 * Used in admin views for author selection.
 */
class ArticleAuthorComposer
{
    /**
     * Bind data to the view
     */
    public function compose(View $view): void
    {
        $authors = $this->getAuthors();
        $view->with('authors', $authors);
    }

    /**
     * Get authors from User module
     */
    private function getAuthors()
    {
        // Try to get from User module
        if (class_exists(\Studiobarg\User\Infrastructure\Models\UserModel::class)) {
            return \Studiobarg\User\Infrastructure\Models\UserModel::query()
                ->select('id', 'name', 'email')
                ->orderBy('name')
                ->get();
        }

        if (class_exists(\studiobarg\User\Models\User::class)) {
            return \studiobarg\User\Models\User::query()
                ->select('id', 'name', 'email')
                ->orderBy('name')
                ->get();
        }

        return collect([]);
    }
}

