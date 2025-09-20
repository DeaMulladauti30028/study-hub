<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;
use Illuminate\Support\Facades\Storage; 
use App\Models\Contribution;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
{
    $user = $request->user();

    // Validate file (keep out of FormRequest to avoid mass-assign)
    $request->validate([
        'avatar' => ['nullable', 'image', 'max:8192'],
    ]);

    // Save safe scalar fields (includes bio now)
    $user->fill($request->safe()->only(['name', 'email', 'bio']));

    if ($user->isDirty('email')) {
        $user->email_verified_at = null;
    }

    // Upload avatar if provided
    if ($request->hasFile('avatar')) {
        if ($user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path); // best-effort cleanup
        }
        $user->avatar_path = $request->file('avatar')->store('avatars', 'public');
    }

    $user->save();

    return Redirect::route('profile.edit')->with('status', 'profile-updated');
}
    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }

    public function show(Request $request): \Illuminate\View\View
{
    $user = $request->user();

    $groups = $user->studyGroups()
        ->latest()
        ->take(6)
        ->get();

    $contributions = class_exists(Contribution::class)
        ? Contribution::where('user_id', $user->id)->latest()->take(6)->get()
        : collect();

    $tasksTotal = $user->assignments()->count();
    $tasksDone  = $user->assignments()->whereNotNull('assignment_user.done_at')->count();

    return view('profile.show', compact('user', 'groups', 'contributions', 'tasksTotal', 'tasksDone'));
}

}
