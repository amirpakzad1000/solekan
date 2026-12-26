<?php

declare(strict_types=1);

/**
 * Common Helper Functions
 *
 * This file contains shared helper functions used across the application.
 */

if (!function_exists('newFeedback')) {
    /**
     * Create a new feedback message for the session.
     *
     * @param string $title
     * @param string $body
     * @param string $type
     * @return void
     */
    function newFeedback(string $title = 'عملیات موفقیت آمیز', string $body = 'عملیات با موفقیت انجام شد', string $type = 'success'): void
    {
        $session = session()->has('feedbacks') ? session()->get('feedbacks') : [];
        $session[] = ['title' => $title, 'body' => $body, 'type' => $type];
        session()->flash('feedbacks', $session);
    }
}

