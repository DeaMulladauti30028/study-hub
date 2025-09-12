<?php

namespace App\Policies;

use App\Models\{GroupMaterial, StudyGroup, User};
use Illuminate\Auth\Access\HandlesAuthorization;

class GroupMaterialPolicy
{
    use HandlesAuthorization;

    /**
     * Member check (owner counts as member)
     */
    protected function isMember(User $user, StudyGroup $group): bool
    {
        if (!$group) return false;

        $isOwner = (int) $group->owner_id === (int) $user->id;

        return $isOwner || $group->members()->where('users.id', $user->id)->exists();
    }

    /**
     * Staff = owner OR moderator
     * Uses StudyGroup::isStaff if available; falls back to owner-only.
     */
    protected function isStaff(User $user, StudyGroup $group): bool
    {
        if (!$group) return false;

        if (method_exists($group, 'isStaff')) {
            return $group->isStaff($user);
        }

        return (int) $group->owner_id === (int) $user->id;
    }

    /**
     * Authorize listing materials for a specific group.
     * Matches: authorize('viewAny', [GroupMaterial::class, $group])
     */
    public function viewAny(User $user, StudyGroup $group): bool
    {
        return $this->isMember($user, $group);
    }

    /**
     * Upload
     * Matches: authorize('create', [GroupMaterial::class, $group])
     */
    public function create(User $user, StudyGroup $group): bool
    {
        return $this->isMember($user, $group);
    }

    /**
     * View a specific material (used by inline preview, etc.)
     * Matches: authorize('view', $material)
     */
    public function view(User $user, GroupMaterial $material): bool
    {
        return $material->group
            && $this->isMember($user, $material->group);
    }

    /**
     * Download
     * Matches: authorize('download', $material)
     */
    public function download(User $user, GroupMaterial $material): bool
    {
        return $this->view($user, $material);
    }

    /**
     * Delete:
     * - author can delete own
     * - staff (owner/moderator) can delete any (moderation)
     * Matches: authorize('delete', $material)
     */
    public function delete(User $user, GroupMaterial $material): bool
    {
        $group = $material->group;
        if (!$group) return false;

        $isUploader   = (int) $material->user_id === (int) $user->id;
        $isGroupStaff = $this->isStaff($user, $group);

        return $isUploader || $isGroupStaff;
    }

    /**
     * Optional: Pin/Unpin (if you use pinned_at or is_pinned)
     * Matches: authorize('pin', $material) / authorize('unpin', $material)
     */
    public function pin(User $user, GroupMaterial $material): bool
    {
        $group = $material->group;
        if (!$group) return false;

        return method_exists($group, 'isStaff')
            ? $group->isStaff($user)
            : (int) $group->owner_id === (int) $user->id;
    }

    public function unpin(User $user, GroupMaterial $material): bool
    {
        return $this->pin($user, $material);
    }
}
