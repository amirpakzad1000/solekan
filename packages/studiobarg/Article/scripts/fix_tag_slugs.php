<?php

/**
 * One-off script: fix malformed tag slugs that contain locale path prefixes
 * (e.g.  "en/tags/digital-marketing"  →  "digital-marketing").
 *
 * Run from project root:
 *   php artisan tinker < modules/studiobarg/Article/scripts/fix_tag_slugs.php
 * OR:
 *   php modules/studiobarg/Article/scripts/fix_tag_slugs.php
 */

require __DIR__ . '/../../../../../bootstrap/app.php';

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

$app = require __DIR__ . '/../../../../../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "=== Fixing malformed tag slugs ===\n";

$malformed = DB::table('slugs')
    ->where('model_type', 'tag')
    ->where('slug', 'like', '%/%')
    ->get();

echo "Found " . count($malformed) . " malformed slug(s).\n";

foreach ($malformed as $row) {
    // Strip locale/path prefixes: "en/tags/x" → "x", "fa/articles/tag/x" → "x"
    $cleaned = preg_replace('#^[a-z]{2}(?:/[a-z_-]+)+/#i', '', $row->slug);
    $cleaned = str_replace('/', '-', $cleaned);
    $cleaned = Str::slug($cleaned, '-', null);

    if ($cleaned === '' || $cleaned === $row->slug) {
        echo "SKIP: {$row->slug} (no change needed)\n";
        continue;
    }

    // Avoid conflicts: if another record already has this slug for same locale, append counter
    $base = $cleaned;
    $counter = 1;
    while (DB::table('slugs')
        ->where('slug', $cleaned)
        ->where('locale', $row->locale)
        ->where('id', '!=', $row->id)
        ->exists()
    ) {
        $counter++;
        $cleaned = $base . '-' . $counter;
    }

    DB::table('slugs')->where('id', $row->id)->update([
        'slug'       => $cleaned,
        'updated_at' => now(),
    ]);

    echo "FIXED: {$row->slug}  →  {$cleaned}  (locale={$row->locale})\n";
}

echo "Done.\n";
