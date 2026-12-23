<?php

namespace App\Http\Middleware;

use App\Models\Classroom;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureClassMember
{
    public function handle(Request $request, Closure $next): Response
    {
        $classroom = $request->route('class');
        $user = $request->user();

        if (! $classroom instanceof Classroom || $user === null) {
            abort(404);
        }

        $membership = $user->activeMembershipFor($classroom);

        if ($membership === null) {
            abort(404);
        }

        $request->attributes->set('class_membership', $membership);

        return $next($request);
    }
}
