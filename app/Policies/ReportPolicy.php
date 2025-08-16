<?php

namespace App\Policies;

use App\Models\Report;
use App\Models\StudyGroup;
use App\Models\User;

class ReportPolicy
{
    /**
     * Helper: is user a member of the group?
     */
    // app/Policies/ReportPolicy.php

protected function isMember(User $user, StudyGroup $group): bool
{
    // owner via attribute
    $isOwner = isset($group->owner_id) && (int)$group->owner_id === (int)$user->id;

    $isMember = $group->members()->whereKey($user->id)->exists();

    return $isOwner || $isMember;
}

protected function isStaff(User $user, StudyGroup $group): bool
{
    $isOwner = isset($group->owner_id) && (int)$group->owner_id === (int)$user->id;

    // assumes moderators() many-to-many relation exists
    $isModerator = method_exists($group, 'moderators')
        ? $group->moderators()->whereKey($user->id)->exists()
        : false;

    return $isOwner || $isModerator;
}


    /**
     * Anyone in the group can create a report.
     * Usage: authorize('create', [Report::class, $group])
     */
    public function create(User $user, StudyGroup $group): bool
    {
        return $this->isMember($user, $group);
    }

    /**
     * Staff-only: list/view the queue for a group.
     * Usage: authorize('viewAny', [Report::class, $group])
     */
    public function viewAny(User $user, StudyGroup $group): bool
    {
        return $this->isStaff($user, $group);
    }

    /**
     * Staff-only: view a specific report.
     * Usage: authorize('view', $report)
     */
    public function view(User $user, Report $report): bool
    {
        return $this->isStaff($user, $report->group);
    }

    /**
     * Staff-only: (for later steps) resolve/dismiss/update a report.
     */
    public function update(User $user, Report $report): bool
    {
        return $this->isStaff($user, $report->group);
    }

    /**
     * Staff-only: (optional) delete a report row.
     */
    public function delete(User $user, Report $report): bool
    {
        return $this->isStaff($user, $report->group);
    }
}
