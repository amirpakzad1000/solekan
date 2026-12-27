<?php

declare(strict_types=1);

namespace Studiobarg\Service\Presentation\Http\ViewComposers;

use Illuminate\View\View;
use Studiobarg\User\Infrastructure\Persistence\Models\UserModel;

/**
 * View Composer for Article Authors
 * 
 * Provides authors data to views that need it.
 * Used in admin views for author selection.
 */
class ServiceAuthorComposer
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
        if (class_exists(UserModel::class)) {
            return UserModel::query()
                ->select('id', 'name', 'email')
                ->orderBy('name')
                ->get();
        }

        if (class_exists(UserModel::class)) {
            return UserModel::query()
                ->select('id', 'name', 'email')
                ->orderBy('name')
                ->get();
        }

        return collect([]);
    }
}

