<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Presentation\ViewComposers;

use Illuminate\View\View;

final class SettingsViewComposer
{
    public function compose(View $view): void
    {
        if (str_starts_with($view->getName(), 'settings::') || $view->offsetExists('settings')) {
            return;
        }

        $settings = [];
        foreach ((array) config('settings.view_bindings', []) as $group => $fields) {
            foreach ($fields as $field => [$key, $default]) {
                $value = setting($key, $default);
                $settings[$group][$field] = is_bool($default) ? (bool) $value : $value;
            }
        }

        $view->with('settings', $settings);
    }
}
