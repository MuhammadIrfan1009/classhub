<?php

namespace App\Policies;

use App\Models\Classroom;
use App\Models\Course;
use App\Models\Event;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class EventPolicy
{
    public function viewAny(User $user, Classroom $classroom): bool
    {
        return $user->isActiveMemberOf($classroom);
    }

    public function view(User $user, Event $event, Classroom $classroom): Response|bool
    {
        if ($event->class_id !== $classroom->getKey() || ! $user->isActiveMemberOf($classroom)) {
            return Response::denyAsNotFound();
        }

        if ($event->isArchived() && ! $user->isAdminOf($classroom)) {
            return Response::denyAsNotFound();
        }

        return true;
    }

    public function create(User $user, Classroom $classroom, ?Semester $semester = null, ?Course $course = null): bool
    {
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

        return $course !== null && $user->canManageCourse($course);
    }

    public function update(User $user, Event $event, Classroom $classroom): bool
    {
        return $event->class_id === $classroom->getKey()
            && ! $event->isArchived()
            && $user->canManageEvent($event);
    }

    public function delete(User $user, Event $event, Classroom $classroom): bool
    {
        return $event->class_id === $classroom->getKey()
            && ! $event->isArchived()
            && $user->canManageEvent($event);
    }

    public function restore(User $user, Event $event, Classroom $classroom): bool
    {
        if ($event->class_id !== $classroom->getKey()
            || ! $event->isArchived()
            || ! $user->isAdminOf($classroom)
            || ! $classroom->isActive()) {
            return false;
        }

        if ($event->semester === null || $event->semester->isArchived()) {
            return false;
        }

        if ($event->course !== null && $event->course->isArchived()) {
            return false;
        }

        return true;
    }
}
