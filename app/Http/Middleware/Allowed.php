<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Signs out someone who was switched off; "can.do:switch" and "can.do:money" need a manager, "can.do:own" an owner. */
class Allowed
{
    public function handle(Request $request, Closure $next, string $what = 'look')
    {
        $user = $request->user();
        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();

            return redirect()->route('login');
        }
        abort_unless(match ($what) {
            'own' => $user->isOwner(), 'switch' => $user->canSwitch(), 'money' => $user->canSeeMoney(), default => true
        }, 403, 'Your account cannot do this. Ask an owner of the console.');

        return $next($request);
    }
}
