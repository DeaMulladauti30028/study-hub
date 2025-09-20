<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'bio',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function studyGroups()
    {
    return $this->belongsToMany(StudyGroup::class)->withPivot('is_moderator')->withTimestamps();
    }

    public function assignments()
    {
        return $this->belongsToMany(Assignment::class)
            ->withPivot('done_at')
            ->withTimestamps();
    }

    public function completedAssignmentsCountForGroup(StudyGroup $group): int
    {
        return $this->assignments()
            ->where('assignments.study_group_id', $group->id)
            ->whereNotNull('assignment_user.done_at')
            ->count();
    }

    public function helpfulContributions()
    {
        return $this->belongsToMany(\App\Models\Contribution::class, 'contribution_helpfuls')->withTimestamps();
    }

    public function preferredCategories()
{
    return $this->belongsToMany(Category::class, 'category_user')->withTimestamps();
}

    

}
