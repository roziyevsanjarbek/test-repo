<?php

namespace App\Support\Internal;

use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Facade;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs an internal request through this application's own HTTP kernel (the
 * `loopback` modes, before the split), then puts the outer request and its
 * signed-in users back as they were.
 */
final class Loopback
{
    public static function handle(Request $inner): Response
    {
        $app = app();
        $outer = $app->bound('request') ? $app['request'] : null;

        $auth = Auth::getFacadeRoot();
        $default = $auth->getDefaultDriver();
        $users = [];
        foreach (array_keys((array) config('auth.guards')) as $name) {
            $guard = $auth->guard($name);
            if (method_exists($guard, 'hasUser') && $guard->hasUser()) {
                $users[$name] = $guard->user();
            }
        }

        try {
            return $app->make(HttpKernel::class)->handle($inner);
        } finally {
            if ($outer) {
                $app->instance('request', $outer);
            }
            Facade::clearResolvedInstance('request');

            Auth::forgetGuards();
            $auth->shouldUse($default);
            foreach ($users as $name => $user) {
                $auth->guard($name)->setUser($user);
            }
        }
    }
}
