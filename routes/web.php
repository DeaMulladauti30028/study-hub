<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\StudyGroupController;
use App\Http\Controllers\GroupSearchController;
use App\Http\Controllers\GroupSessionController;
use App\Http\Controllers\GroupMaterialController;
use App\Http\Controllers\GroupAssignmentController;
use App\Http\Controllers\ContributionController;
use App\Http\Controllers\ContributionCommentController;
use App\Http\Controllers\ContributionEndorseController;
use App\Http\Controllers\GroupModeratorController;
use App\Http\Controllers\GroupMaterialPinController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\PreferencesController;

Route::redirect('/', '/home');

Route::middleware(['auth', 'verified'])->group(function () {
    // Home / Profile
    Route::get('/home', [HomeController::class, 'index'])->name('home');
    Route::get('/me', [ProfileController::class, 'show'])->name('profile.show.public');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Global search (single declaration)
    Route::get('/search', [GroupSearchController::class, 'global'])->name('search.index');


    // Groups
    Route::get('/groups', [StudyGroupController::class, 'index'])->name('groups.index');
    Route::get('/groups/create', [StudyGroupController::class, 'create'])->name('groups.create');
    Route::post('/groups', [StudyGroupController::class, 'store'])->name('groups.store');
    Route::get('/groups/{group}', [StudyGroupController::class, 'show'])->name('groups.show');
    Route::post('/groups/{group}/join', [StudyGroupController::class, 'join'])->name('groups.join');
    Route::delete('/groups/{group}/leave', [StudyGroupController::class, 'leave'])->name('groups.leave');

    Route::get('/preferences', [PreferencesController::class, 'edit'])->name('preferences.edit');
    Route::post('/preferences', [PreferencesController::class, 'update'])->name('preferences.update');

    // My Groups (new)
    Route::get('/my-groups', [StudyGroupController::class, 'mine'])->name('groups.mine');

    // Group-scoped features
    Route::prefix('groups/{group}')->group(function () {
        // Sessions
        Route::get('sessions',        [GroupSessionController::class, 'index'])->name('groups.sessions.index');
        Route::get('sessions/create', [GroupSessionController::class, 'create'])->name('groups.sessions.create');
        Route::post('sessions',       [GroupSessionController::class, 'store'])->name('groups.sessions.store');

        // Materials
        Route::get('materials', [GroupMaterialController::class, 'index'])->name('groups.materials.index');
        Route::post('materials', [GroupMaterialController::class, 'store'])->name('groups.materials.store');
        Route::get('materials/{material}/download', [GroupMaterialController::class, 'download'])->name('groups.materials.download');
        Route::delete('materials/{material}', [GroupMaterialController::class, 'destroy'])->name('groups.materials.destroy');
        Route::get('materials/{material}/preview',[GroupMaterialController::class, 'preview'])->name('groups.materials.preview');

        // Tasks
        Route::get('tasks',                      [GroupAssignmentController::class, 'index'])->name('groups.tasks.index');
        Route::post('tasks/{assignment}/toggle', [GroupAssignmentController::class, 'toggleDone'])->name('groups.tasks.toggle');
        Route::get('tasks/create',               [GroupAssignmentController::class, 'create'])->name('groups.tasks.create');
        Route::post('tasks',                     [GroupAssignmentController::class, 'store'])->name('groups.tasks.store');
        Route::get('tasks/{assignment}/edit',    [GroupAssignmentController::class, 'edit'])->name('groups.tasks.edit');
        Route::put('tasks/{assignment}',         [GroupAssignmentController::class, 'update'])->name('groups.tasks.update');
        Route::delete('tasks/{assignment}',      [GroupAssignmentController::class, 'destroy'])->name('groups.tasks.destroy');

        // Contributions
        Route::get('contributions',                         [ContributionController::class, 'index'])->name('groups.contributions.index');
        Route::get('contributions/create',                  [ContributionController::class, 'create'])->name('groups.contributions.create');
        Route::post('contributions',                        [ContributionController::class, 'store'])->name('groups.contributions.store');
        Route::get('contributions/{contribution}',          [ContributionController::class, 'show'])->name('groups.contributions.show');
        Route::get('contributions/{contribution}/file',     [ContributionController::class, 'file'])->name('groups.contributions.file');
        Route::get('contributions/{contribution}/edit',     [ContributionController::class, 'edit'])->name('groups.contributions.edit');
        Route::put('contributions/{contribution}',          [ContributionController::class, 'update'])->name('groups.contributions.update');
        Route::delete('contributions/{contribution}',       [ContributionController::class, 'destroy'])->name('groups.contributions.destroy');
        Route::post('contributions/{contribution}/helpful', [ContributionController::class, 'toggleHelpful'])->name('groups.contributions.helpful.toggle');

        Route::post('contributions/{contribution}/comments', [ContributionCommentController::class, 'store'])->name('groups.contributions.comments.store');
        Route::delete('contributions/{contribution}/comments/{comment}', [ContributionCommentController::class, 'destroy'])->name('groups.contributions.comments.destroy');

        Route::post('contributions/{contribution}/endorse',  [ContributionEndorseController::class, 'store'])->name('contributions.endorse');
        Route::delete('contributions/{contribution}/endorse', [ContributionEndorseController::class, 'destroy'])->name('contributions.unendorse');

        // Moderators
        Route::post('moderators/{user}/promote', [GroupModeratorController::class, 'promote'])->name('groups.moderators.promote');
        Route::post('moderators/{user}/demote',  [GroupModeratorController::class, 'demote'])->name('groups.moderators.demote');

        // Pins
        Route::post('materials/{material}/pin',   [GroupMaterialPinController::class, 'store'])->name('groups.materials.pin');
        Route::delete('materials/{material}/pin', [GroupMaterialPinController::class, 'destroy'])->name('groups.materials.unpin');

        // Reports
        Route::get('reports',                [ReportsController::class, 'index'])->name('groups.reports.index');
        Route::post('reports',               [ReportsController::class, 'store'])->name('groups.reports.store');
        Route::get('reports/{report}',       [ReportsController::class, 'show'])->name('groups.reports.show');
        Route::post('reports/{report}/dismiss', [ReportsController::class, 'dismiss'])->name('groups.reports.dismiss');
        Route::post('reports/{report}/action',  [ReportsController::class, 'takeAction'])->name('groups.reports.action');

        // Group-scoped search
        Route::get('search', [GroupSearchController::class, 'index'])->name('groups.search.index');
    });
});

require __DIR__.'/auth.php';
