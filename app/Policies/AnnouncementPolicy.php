<?php

namespace App\Policies;

use App\Enums\AnnouncementCategory;
use App\Enums\AnnouncementPriority;
use App\Models\Announcement;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class AnnouncementPolicy
{
    public function viewAny(User $user, Classroom $classroom): bool
    {
        return $user->isActiveMemberOf($classroom);
    }

    public function view(User $user, Announcement $announcement, Classroom $classroom): Response|bool
    {
        if ($announcement->class_id !== $classroom->getKey() || ! $user->isActiveMemberOf($classroom)) {
            return Response::denyAsNotFound();
        }

        $isVisible = Announcement::query()
            ->whereKey($announcement->getKey())
            ->visibleToMembers()
            ->exists();

        if (! $isVisible && ! $user->canManageAnnouncement($announcement)) {
            return Response::denyAsNotFound();
        }

        return true;
    }

    public function create(
        User $user,
        Classroom $classroom,
        ?Semester $semester = null,
        ?Course $course = null,
        ?AnnouncementCategory $category = null,
        ?AnnouncementPriority $priority = null,
        bool $isPinned = false,
    ): bool {
        if (! $classroom->isActive()) {
            return false;
        }

        if ($semester !== null && ($semester->class_id !== $classroom->getKey() || $semester->isArchived())) {
            return false;
        }

        if ($course !== null && ($course->class_id !== $classroom->getKey() || $course->isArchived())) {
            return false;
        }

        if ($user->isAdminOf($classroom)) {
            return true;
        }

        if ($course === null || ! $user->canManageCourse($course)) {
            return false;
        }

        if ($isPinned) {
            return false;
        }

        if ($category !== null && ! $category->allowedForPj()) {
            return false;
        }

        if ($priority === AnnouncementPriority::Emergency) {
            return false;
        }

        return true;
    }

    public function update(User $user, Announcement $announcement, Classroom $classroom): bool
    {
        return $announcement->class_id === $classroom->getKey()
            && ! $announcement->isArchived()
            && $user->canManageAnnouncement($announcement);
    }

    public function publish(User $user, Announcement $announcement, Classroom $classroom): bool
    {
        return $announcement->class_id === $classroom->getKey()
            && ! $announcement->isArchived()
            && ! $announcement->isVisibleToMembers()
            && $user->canManageAnnouncement($announcement);
    }

    public function archive(User $user, Announcement $announcement, Classroom $classroom): bool
    {
        return $announcement->class_id === $classroom->getKey()
            && ! $announcement->isArchived()
            && $user->canManageAnnouncement($announcement);
    }

    public function pin(User $user, Classroom $classroom): bool
    {
        return $user->isAdminOf($classroom) && $classroom->isActive();
    }

    public function downloadAttachment(User $user, Announcement $announcement, Classroom $classroom): Response|bool
    {
        return $this->view($user, $announcement, $classroom);
    }
}
