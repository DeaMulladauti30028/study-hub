<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;

class PreferencesController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user();

        // Load top-level categories with children
        $parents = Category::with('children')->whereNull('parent_id')->orderBy('name')->get();

        $selected = $user->preferredCategories()->pluck('categories.id')->all();

        return view('profile.preferences', compact('parents','selected'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'categories'   => ['array'],
            'categories.*' => ['integer','exists:categories,id'],
        ]);

        $ids = $data['categories'] ?? [];

        $request->user()->preferredCategories()->sync($ids);

        return redirect()->route('preferences.edit')->with('status','Preferences updated.');
    }
}
