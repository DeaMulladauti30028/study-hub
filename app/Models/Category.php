<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $fillable = ['name','slug','parent_id'];

    public function parent()  { return $this->belongsTo(Category::class, 'parent_id'); }
    public function children(){ return $this->hasMany(Category::class, 'parent_id'); }

    public function groups()
    {
        // current model key on pivot = category_id, related key = group_id
        return $this->belongsToMany(\App\Models\StudyGroup::class, 'category_group', 'category_id', 'group_id')
                    ->withTimestamps();
    }
    

}