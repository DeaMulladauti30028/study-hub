<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $tree = [
            'Computer Science' => ['Algorithms','Data Structures','Operating Systems','Databases','Networking','AI/ML','Web'],
            'Law'              => ['Criminal Law','Civil Law','International Law','Constitutional Law'],
            'Business'         => ['Accounting','Finance','Marketing','Operations'],
            'Medicine'         => ['Anatomy','Physiology','Pathology','Pharmacology'],
        ];

        foreach ($tree as $parent => $children) {
            $p = Category::firstOrCreate(
                ['slug' => Str::slug($parent)],
                ['name' => $parent, 'parent_id' => null]
            );

            foreach ($children as $child) {
                Category::firstOrCreate(
                    ['slug' => Str::slug($parent.'-'.$child)],
                    ['name' => $child, 'parent_id' => $p->id]
                );
            }
        }
    }
}
