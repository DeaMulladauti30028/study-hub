<?php

namespace App\Support;

use App\Models\Tag;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TagService
{
    /**
     * Sync tags on a taggable model from an array of strings.
     * - Trims, dedupes, lowercases slugs
     * - Upserts tags by slug (keeps original casing in name if provided)
     */
    public static function sync(Model $taggable, array $names): void
    {
        // Normalize names
        $clean = collect($names)
            ->filter(fn($v) => is_string($v) && trim($v) !== '')
            ->map(fn($v) => trim($v))
            ->unique();

        if ($clean->isEmpty()) {
            $taggable->tags()->sync([]); // remove all tags if passing empty array intentionally
            return;
        }

        DB::transaction(function () use ($taggable, $clean) {
            $ids = [];
            foreach ($clean as $name) {
                $slug = Str::slug(Str::limit(mb_strtolower($name), 80, ''));
                if ($slug === '') continue;

                // Upsert tag by slug
                $tag = Tag::firstOrCreate(
                    ['slug' => $slug],
                    ['name' => Str::limit($name, 80, '')]
                );
                $ids[] = $tag->id;
            }

            $taggable->tags()->sync($ids);
        });
    }
}
