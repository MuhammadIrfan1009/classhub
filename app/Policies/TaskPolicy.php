<?php

namespace App\Policies;

use App\Models\Classroom;
use App\Models\Course;
use App\Models\Task;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TaskPolicy
{
    public function viewAny(User $user, Classroom $classroom): bool
    {
        return $user->isActiveMemberOf($classroom);
    }

    public function view(User $user, Task $task, Classroom $classroom): Response|bool
    {
        if ($task->class_id !== $classroom->getKey() || ! $user->isActiveMemberOf($classroom)) {
            return Response::denyAsNotFound();
        }

        if ($task->isDraft() && ! $user->canManageCourse($task->course)) {
            return Response::denyAsNotFound();
        }

        return true;
    }

    public function create(User $user, Course $course, Classroom $classroom): bool
    {
        return $course->class_id === $classroom->getKey()
            && $user->canManageCourse($course);
    }

    public function update(User $user, Task $task, Classroom $classroom): bool
    {
        return $task->class_id === $classroom->getKey()
            && ! $task->isArchived()
            && $user->canManageCourse($task->course);
    }

    public function publish(User $user, Task $task, Classroom $classroom): bool
    {
        return $task->class_id === $classroom->getKey()
            && $task->isDraft()
            && $user->canManageCourse($task->course);
    }

    public function archive(User $user, Task $task, Classroom $classroom): bool
    {
        return $task->class_id === $classroom->getKey()
            && ! $task->isArchived()
            && $user->canManageCourse($task->course);
    }

    public function downloadAttachment(User $user, Task $task, Classroom $classroom): Response|bool
    {
        return $this->view($user, $task, $classroom);
    }
}
