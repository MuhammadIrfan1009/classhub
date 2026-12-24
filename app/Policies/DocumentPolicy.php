<?php

namespace App\Policies;

use App\Models\Classroom;
use App\Models\Course;
use App\Models\Document;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class DocumentPolicy
{
    public function viewAny(User $user, Classroom $classroom): bool
    {
        return $user->isActiveMemberOf($classroom);
    }

    public function view(User $user, Document $document, Classroom $classroom): Response|bool
    {
        if ($document->class_id !== $classroom->getKey() || ! $user->isActiveMemberOf($classroom)) {
            return Response::denyAsNotFound();
        }

        if ($document->isArchived() && ! $user->isAdminOf($classroom)) {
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

    public function update(User $user, Document $document, Classroom $classroom): bool
    {
        return $document->class_id === $classroom->getKey()
            && ! $document->isArchived()
            && $user->canManageDocument($document);
    }

    public function delete(User $user, Document $document, Classroom $classroom): bool
    {
        return $document->class_id === $classroom->getKey()
            && ! $document->isArchived()
            && $user->canManageDocument($document);
    }

    public function restore(User $user, Document $document, Classroom $classroom): bool
    {
        if ($document->class_id !== $classroom->getKey()
            || ! $document->isArchived()
            || ! $user->isAdminOf($classroom)
            || ! $classroom->isActive()) {
            return false;
        }

        if ($document->semester === null || $document->semester->isArchived()) {
            return false;
        }

        if ($document->course !== null && $document->course->isArchived()) {
            return false;
        }

        return true;
    }

    public function download(User $user, Document $document, Classroom $classroom): Response|bool
    {
        return $this->view($user, $document, $classroom);
    }
}
