<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\JwtService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $this->bearerToken($request);
        if (!$token) {
            return response()->json(['message' => 'Pristup odbijen. Token nije prisutan.'], 401);
        }

        try {
            $payload = JwtService::decode($token, (string) env('JWT_SECRET', 'dev-secret'));
        } catch (\Throwable $e) {
            return response()->json(['message' => 'Token je nevazeci.'], 403);
        }

        $user = User::find($payload['id'] ?? null);
        if (!$user) {
            return response()->json(['message' => 'Korisnik nije pronadjen.'], 404);
        }

        $request->attributes->set('auth_user', $user);

        return $next($request);
    }

    private function bearerToken(Request $request): ?string
    {
        $header = (string) $request->header('Authorization', '');
        if (str_starts_with($header, 'Bearer ')) {
            return trim(substr($header, 7));
        }

        return null;
    }
}
