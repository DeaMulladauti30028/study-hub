<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Contribution extends Model
{
    use HasFactory;

    protected $casts = [
        'accepted_at' => 'datetime',
        'is_accepted' => 'boolean',
    ];

    protected $fillable = [
        'study_group_id',
        'user_id',
        'title',
        'content',
        'file_path',
        'mime_type',
        'is_edited',
    ];

    // ---------- Relationships ----------

    public function acceptedBy()
    {
        return $this->belongsTo(User::class, 'accepted_by');
    }

    public function group()
    {
        return $this->belongsTo(StudyGroup::class, 'study_group_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function helpfuls()
    {
        return $this->belongsToMany(User::class, 'contribution_helpfuls')->withTimestamps();
    }

    public function comments()
    {
        return $this->hasMany(ContributionComment::class)->latest();
    }

    public function tags()
    {
        return $this->morphToMany(\App\Models\Tag::class, 'taggable')->withTimestamps();
    }

    /** Scope: filter contributions by tag slug(s). */
    public function scopeWithTag($query, $slugOrSlugs)
    {
        $slugs = is_array($slugOrSlugs) ? $slugOrSlugs : [$slugOrSlugs];
        return $query->whereHas('tags', fn($q) => $q->whereIn('slug', $slugs));
    }

    // ---------- Search helpers/scopes ----------

    /** Escape \, %, _ and wrap in %...% */
    protected static function likePattern(?string $term): ?string
    {
        if (!filled($term)) return null;
        $escaped = str_replace(['\\','%','_'], ['\\\\','\%','\_'], $term);
        return "%{$escaped}%";
    }

    /**
     * Search title + content + tags (name/slug).
     * Case-insensitive via LOWER(...) LIKE LOWER(?), portable across MySQL/Postgres.
     */
    public function scopeSearch($q, ?string $term)
    {
        $pattern = self::likePattern($term);
        if (!$pattern) return $q;

        return $q->where(function ($qq) use ($pattern) {
            $qq->whereRaw('LOWER(title) LIKE LOWER(?)', [$pattern])
               ->orWhereRaw('LOWER(content) LIKE LOWER(?)', [$pattern])
               ->orWhereHas('tags', function ($t) use ($pattern) {
                   $t->whereRaw('LOWER(name) LIKE LOWER(?)', [$pattern])
                     ->orWhereRaw('LOWER(slug) LIKE LOWER(?)', [$pattern]);
               });
        });
    }
}
