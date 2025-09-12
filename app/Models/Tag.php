<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Tag extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug'];

    // Reverse relations (optional helpers)
    public function contributions()
    {
        return $this->morphedByMany(Contribution::class, 'taggable')->withTimestamps();
    }

    public function materials()
    {
        return $this->morphedByMany(GroupMaterial::class, 'taggable')->withTimestamps();
    }
}
