<?php

// namespace App\Http\Middleware;

// use Closure;
// use Illuminate\Http\Request;
// use Symfony\Component\HttpFoundation\Response;

// class EnsureAddonAuthenticated
// {
//     /**
//      * Handle an incoming request.
//      *
//      * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
//      */
//     public function handle(Request $request, Closure $next): Response
//     {
//         if (!$request->session()->has('addon_user')) {
//             return response()->view('auth.session-expired', [], 401);
//         }
//         return $next($request);
//     }
// }


namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAddonAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->session()->has('addon_user')) {
            return response()->view('auth.session-expired', [], 401);
        }

        return $next($request);
    }
}

