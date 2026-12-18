<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Only tokens from a parent login in the app. A tracked phone also holds a token
 * of the family account; it must not read the other children's locations.
 */
class ParentAppToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->user()?->currentAccessToken();

        if (!$token || !in_array('parent', $token->abilities ?? [], true)) {
            return response()->json([
                'error' => true,
                'message' => 'Sign in as a parent in the app',
                'code' => 'PARENT_LOGIN_REQUIRED',
            ], 403);
        }

        return $next($request);
    }
}
