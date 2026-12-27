<?php

declare(strict_types=1);

namespace Studiobarg\Settings\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class CleanupDuplicateSettings extends Command
{
    protected $signature = 'settings:cleanup-duplicates';
    
    protected $description = 'Remove duplicate settings entries';

    public function handle(): int
    {
        $this->info('Starting cleanup of duplicate settings...');
        
        // Get all settings ordered by key and created_at
        $settings = DB::table('settings')
            ->orderBy('key')
            ->orderBy('created_at')
            ->get();
        
        $processedKeys = [];
        $deletedCount = 0;
        
        foreach ($settings as $setting) {
            // Check if we've seen this key before
            if (isset($processedKeys[$setting->key])) {
                // This is a duplicate - delete it
                DB::table('settings')->where('id', $setting->id)->delete();
                $deletedCount++;
                $this->line("Deleted duplicate setting: {$setting->key} (ID: {$setting->id})");
            } else {
                // Mark this key as processed
                $processedKeys[$setting->key] = true;
            }
        }
        
        if ($deletedCount > 0) {
            app(\Studiobarg\Settings\Application\Contracts\SettingCacheInterface::class)->refresh();
        }

        $this->info("Cleanup completed. Removed {$deletedCount} duplicate settings.");
        
        // Show remaining settings count
        $remainingCount = DB::table('settings')->count();
        $this->info("Remaining settings: {$remainingCount}");
        
        return self::SUCCESS;
    }
}