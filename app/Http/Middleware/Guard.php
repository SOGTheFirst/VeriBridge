<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;

class Guard
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, $guard = null): Response
    {
        $selectedGuard = $guard ?: 'user';

        if (!auth($selectedGuard)->check()) {
            return redirect()->route($selectedGuard . '.login');
        }
        $user = auth($selectedGuard)->user();
        $activeProjectUuid = $user->activeProject?->uuid;
        URL::defaults(['uuid' => $activeProjectUuid]);
        if(request()->routeIs('user.logout'))
        {
            return $next($request);
        }
        
        if($selectedGuard == 'user')
        {
            
            if($user->hasVerifiedEmail()) {
                if (!request()->routeIs('user.projects*')) {
                    $routeProjectUuid = $request->route('uuid');

                    if ($routeProjectUuid) {
                        $routeProject = $user->projects()->where('uuid', $routeProjectUuid)->first();

                        if ($routeProject && (string) $user->active_project_id !== (string) $routeProject->id) {
                            $user->active_project_id = $routeProject->id;
                            $user->save();

                            return redirect()->route($request->route()->getName(), $request->route()->parameters());
                        }
                    }

                    if (!$user->activeProject)
                    {
                        if($user->projects()->count() > 0)
                        {
                            $p = $user->projects()->latest()->first();
                            $user->active_project_id = $p->id;
                            $user->save();

                            return redirect()->route($request->route()->getName(), array_merge($request->route()->parameters(), ['uuid' => $p->uuid]));
                        }
                        return redirect()->route('user.projects.create')->with('error', 'Please create a project to access the dashboard.');
                    }
                }
            }
        }

        return $next($request);
    }
}
