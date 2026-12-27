<?php

namespace App\Http\Middleware;

use Closure;

/**
 * CheckRole.
 *
 * @author   Ladybird <info@ladybirdweb.com>
 */
class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param \Illuminate\Http\Request $request
     * @param \Closure                 $next
     *
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        if (!$request->user()) {
            if ($request->ajax()) {
                $result = ['fails' => __('Unauthorized! Please login again')];

                return response()->json(compact('result'));
            }

            return redirect()->guest('auth/login');
        }

        if ($request->user()->role == 'admin') {
            return $next($request);
        }

        return redirect('guest')->with('fails', __('You are not Authorised'));
    }
}
