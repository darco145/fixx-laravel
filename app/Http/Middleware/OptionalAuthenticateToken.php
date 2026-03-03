<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\JwtService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class OptionalAuthenticateToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $header = (string) $request->header('Authorization', '');
        if (!str_starts_with($header, 'Bearer ')) {
            return $next($request);
        }

        $token = trim(substr($header, 7));

        try {
            $payload = JwtService::decode($token, (string) env('JWT_SECRET', 'dev-secret'));
            $user = User::find($payload['id'] ?? null);
            if ($user) {
                $request->attributes->set('auth_user', $user);
            }
        } catch (\Throwable $e) {
            // Ignore invalid optional token.
        }

        return $next($request);
    }
}
