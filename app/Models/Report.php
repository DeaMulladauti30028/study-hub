<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Report extends Model
{
    use HasFactory;

    protected $fillable = [
        'study_group_id','reporter_id','reportable_type','reportable_id',
        'reason','status','handled_by','handled_at','moderator_note',
    ];

    protected $casts = [
        'handled_at' => 'datetime',
    ];

    // Relationships
    public function group()
    {
        return $this->belongsTo(StudyGroup::class, 'study_group_id');
    }

    public function reporter()
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function reportable()
    {
        return $this->morphTo();
    }

    // Scopes / helpers
    public function scopeOpen($query)
    {
        return $query->where('status', 'open');
    }

    public function scopeForGroup($query, $groupId)
    {
        return $query->where('study_group_id', $groupId);
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }
}
