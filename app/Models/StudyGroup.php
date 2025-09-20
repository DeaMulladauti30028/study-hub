<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudyGroup extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'description', 'owner_id'];

    /**
     * Members pivot now explicitly uses 'study_group_user' and carries 'is_moderator'
     */
    public function members()
    {
        return $this->belongsToMany(User::class, 'study_group_user')
            ->withPivot('is_moderator')
            ->withTimestamps();
    }

    /**
     * Convenience relation for moderators only
     */
    public function moderators()
    {
        return $this->belongsToMany(User::class, 'study_group_user')
            ->withPivot('is_moderator')
            ->wherePivot('is_moderator', true);
    }

    public function sessions()
    {
        return $this->hasMany(GroupSession::class);
    }

    public function nextSession()
    {
        return $this->hasOne(GroupSession::class)
            ->where('starts_at', '>=', now())
            ->orderBy('starts_at', 'asc');
    }

    public function assignments()
    {
        return $this->hasMany(Assignment::class);
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function reports()
    {
        return $this->hasMany(\App\Models\Report::class);
    }

    public function categories()
    {
        // Pivot is category_group(group_id, category_id)
        return $this->belongsToMany(\App\Models\Category::class, 'category_group', 'group_id', 'category_id')
                    ->withTimestamps();
    }

    // ---------- Helpers ----------

    public function isMember(User $user): bool
    {
        return $this->members()->whereKey($user->id)->exists();
    }

    public function isOwner(User $user): bool
    {
        return (int) $this->owner_id === (int) $user->id;
    }

    public function isModerator(User $user): bool
    {
        return $this->members()
            ->where('users.id', $user->id)
            ->wherePivot('is_moderator', true)
            ->exists();
    }

    public function isStaff(User $user): bool
    {
        return $this->isOwner($user) || $this->isModerator($user);
    }

    public function isOwnerOrModerator(User $user): bool
    {
        return $this->isStaff($user);
    }
}
