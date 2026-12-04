<?php

namespace App\Http\Middleware;

use App\Http\Controllers\ApexController;
use Closure;
use Illuminate\Http\Request;

class ActiveAccount
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        abort_unless($user->disabled_at === null && in_array($user->role, ApexController::ROLES, true), 403);

        return $next($request);
    }
}
