<?php

namespace App\Http\Controllers;

use App\Actions\CourseAssignment\AssignCoursePj;
use App\Actions\CourseAssignment\RevokeCoursePj;
use App\Http\Requests\CourseAssignment\StoreCourseAssignmentRequest;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\CourseAssignment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CourseAssignmentController extends Controller
{
    public function store(
        StoreCourseAssignmentRequest $request,
        Classroom $class,
        Course $course,
        AssignCoursePj $action,
    ): RedirectResponse {
        $action->execute(
            classroom: $class,
            course: $course,
            targetMember: $request->targetMember(),
            admin: $request->user(),
        );

        return redirect()
            ->route('classes.courses.show', [$class, $course])
            ->with('status', 'PJ mata kuliah berhasil ditunjuk.');
    }

    public function confirmRevoke(Classroom $class, Course $course, CourseAssignment $assignment): View
    {
        if ($assignment->course_id !== $course->getKey() || $assignment->class_id !== $class->getKey()) {
            abort(404);
        }

        Gate::authorize('revoke', [$assignment, $course, $class]);

        $assignment->load(['member.user']);

        return view('courses.revoke-pj', [
            'classroom' => $class,
            'course' => $course,
            'assignment' => $assignment,
        ]);
    }

    public function destroy(
        Request $request,
        Classroom $class,
        Course $course,
        CourseAssignment $assignment,
        RevokeCoursePj $action,
    ): RedirectResponse {
        if ($assignment->course_id !== $course->getKey() || $assignment->class_id !== $class->getKey()) {
            abort(404);
        }

        Gate::authorize('revoke', [$assignment, $course, $class]);

        $action->execute($class, $course, $assignment, $request->user());

        return redirect()
            ->route('classes.courses.show', [$class, $course])
            ->with('status', 'Penugasan PJ mata kuliah berhasil dicabut.');
    }
}
