<?php

namespace App\Policies;

use App\Models\Classroom;
use App\Models\Course;
use App\Models\CourseAssignment;
use App\Models\User;

class CourseAssignmentPolicy
{
    public function assign(User $user, Course $course, Classroom $classroom): bool
    {
        return $course->class_id === $classroom->getKey()
            && $user->isAdminOf($classroom)
            && $classroom->isActive()
            && ! $course->isArchived()
            && ! $course->semester->isArchived();
    }

    public function revoke(User $user, CourseAssignment $assignment, Course $course, Classroom $classroom): bool
    {
        return $assignment->class_id === $classroom->getKey()
            && $assignment->course_id === $course->getKey()
            && $course->class_id === $classroom->getKey()
            && $user->isAdminOf($classroom)
            && $classroom->isActive()
            && ! $course->isArchived()
            && ! $course->semester->isArchived()
            && $assignment->isActive();
    }
}
