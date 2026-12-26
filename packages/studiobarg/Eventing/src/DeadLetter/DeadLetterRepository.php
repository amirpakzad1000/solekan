<?php

declare(strict_types=1);

namespace Eventing\DeadLetter;

use Eventing\Contracts\DeadLetterRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

final class DeadLetterRepository implements DeadLetterRepositoryInterface
{
    public function store(
        string  $eventName,
        string  $payload,
        string  $errorMessage,
        ?string $stackTrace = null,
    ): void {
        try {
            $decoded = json_decode($payload, true);
            $eventId = is_array($decoded) && is_string($decoded['event_id'] ?? null)
                ? $decoded['event_id']
                : (string) Str::uuid();

            DB::table('dead_letters')->insert([
                'event_id'      => $eventId,
                'event_name'    => $eventName,
                'payload'       => $payload,
                'error_message' => $errorMessage,
                'stack_trace'   => $stackTrace,
                'failed_at'     => now(),
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);
        } catch (\Throwable $e) {
            Log::error('DeadLetterRepository: failed to write dead_letters', [
                'event_name' => $eventName,
                'error'      => $e->getMessage(),
            ]);
        }
    }
}
