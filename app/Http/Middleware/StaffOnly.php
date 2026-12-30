<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class StaffOnly
{
    public function handle(Request $request, Closure $next, ?string $role = null)
    {
        $u = $request->user();
        if (! $u || ! $u->is_active) {
            return redirect()->route('admin.login');
        }
        if ($role === 'owner' && ! $u->isOwner()) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'forbidden'], 403);
            }
            abort(403);
        }

        return $next($request);
    }
}
