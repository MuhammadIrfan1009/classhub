<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Queries\DashboardQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function show(Request $request, Classroom $class, DashboardQuery $query): View
    {
        Gate::authorize('view', $class);

        $data = $query->for($class, $request->user());

        return view('classes.dashboard', [
            'classroom' => $data['classroom'],
            'activeSemester' => $data['activeSemester'],
            'highlightedAnnouncements' => $data['highlightedAnnouncements'],
            'recentAnnouncements' => $data['recentAnnouncements'],
            'upcomingTasks' => $data['upcomingTasks'],
            'upcomingEvents' => $data['upcomingEvents'],
            'membership' => $request->attributes->get('class_membership'),
            'activeMembersCount' => $data['activeMembersCount'],
            'isAdmin' => $data['isAdmin'],
            'recentActivities' => $data['recentActivities'],
        ]);
    }

    public function redirect(Classroom $class): RedirectResponse
    {
        Gate::authorize('view', $class);

        return redirect()->route('classes.show', $class);
    }
}
