<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            if (Schema::hasTable('slug_history') && Schema::hasTable('seo_meta')) {
                // Drop foreign key if exists
                Schema::table('slug_history', function (Blueprint $table) {
                    try {
                        $table->dropForeign(['seo_meta_id']);
                    } catch (\Throwable) {
                        // Ignore if FK name differs or not present
                    }
                });

                // Alter columns to CHAR(36) for UUID
                DB::statement('ALTER TABLE seo_meta MODIFY id CHAR(36) NOT NULL');
                DB::statement('ALTER TABLE slug_history MODIFY id CHAR(36) NOT NULL');
                DB::statement('ALTER TABLE slug_history MODIFY seo_meta_id CHAR(36) NOT NULL');

                // Re-add foreign key
                Schema::table('slug_history', function (Blueprint $table) {
                    $table->foreign('seo_meta_id')
                        ->references('id')
                        ->on('seo_meta')
                        ->onDelete('cascade');
                });
            }
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            if (Schema::hasTable('slug_history') && Schema::hasTable('seo_meta')) {
                // UUID values cannot be losslessly narrowed to the former ULID width.
                // MySQL DDL implicitly commits; fail before dropping the foreign key.
                if (DB::table('seo_meta')->whereRaw('CHAR_LENGTH(id) > 26')->exists()
                    || DB::table('slug_history')->whereRaw('CHAR_LENGTH(id) > 26 OR CHAR_LENGTH(seo_meta_id) > 26')->exists()) {
                    throw new \RuntimeException('Cannot roll back SEO UUID columns without losing identifiers. Restore a reviewed pre-upgrade backup instead.');
                }

                Schema::table('slug_history', function (Blueprint $table) {
                    try {
                        $table->dropForeign(['seo_meta_id']);
                    } catch (\Throwable) {
                    }
                });

                DB::statement('ALTER TABLE seo_meta MODIFY id CHAR(26) NOT NULL');
                DB::statement('ALTER TABLE slug_history MODIFY id CHAR(26) NOT NULL');
                DB::statement('ALTER TABLE slug_history MODIFY seo_meta_id CHAR(26) NOT NULL');

                Schema::table('slug_history', function (Blueprint $table) {
                    $table->foreign('seo_meta_id')
                        ->references('id')
                        ->on('seo_meta')
                        ->onDelete('cascade');
                });
            }
        }
    }
};
