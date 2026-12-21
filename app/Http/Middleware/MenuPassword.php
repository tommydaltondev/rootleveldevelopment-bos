<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Browser sign-in box (HTTP Basic auth) for the game menu and the guide.
 * Students never see it: game pages such as /salamis/join stay open.
 *
 * The username and password come only from the server's .env
 * (MENU_AUTH_USER, MENU_AUTH_PASSWORD), never from code or Git.
 * If they are not set: open on a developer's machine, closed in production.
 */
class MenuPassword
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = (string) config('games.menu_auth.user');
        $password = (string) config('games.menu_auth.password');

        if ($user === '' || $password === '') {
            if (app()->environment('local', 'testing')) {
                return $next($request);
            }

            abort(503, 'The menu password has not been set up yet.');
        }

        // Compare both even if the first fails, so timing reveals nothing.
        $userOk = hash_equals($user, (string) $request->getUser());
        $passwordOk = hash_equals($password, (string) $request->getPassword());

        if (! ($userOk && $passwordOk)) {
            return response('Sign in to see the games menu.', 401, [
                'WWW-Authenticate' => 'Basic realm="Classroom Games", charset="UTF-8"',
            ]);
        }

        return $next($request);
    }
}
