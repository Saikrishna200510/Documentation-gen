<?php

namespace App\Http\Middleware;

use App\Models\Role;
use App\Models\User;
use App\Models\UserProfile;
use App\Services\NeonJwtVerifier;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class NeonAuthMiddleware
{
    public function __construct(private readonly NeonJwtVerifier $verifier)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $authHeader = $request->header('Authorization', '');
        if (!str_starts_with($authHeader, 'Bearer ')) {
            return response()->json(['message' => 'Authentication token required.'], 401);
        }

        $token = trim(substr($authHeader, 7));
        if ($token === '') {
            return response()->json(['message' => 'Authentication token is empty.'], 401);
        }

        try {
            $claims = $this->verifier->verify($token);
        } catch (Throwable $e) {
            return response()->json([
                'message' => 'Invalid or expired authentication token.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 401);
        }

        $user = $this->resolveUser($claims);
        if (!$user || !$user->is_active) {
            return response()->json(['message' => 'User account is inactive or unavailable.'], 403);
        }

        Auth::setUser($user);
        $request->setUserResolver(fn () => $user);

        return $next($request);
    }

    private function resolveUser(array $claims): ?User
    {
        $sub = (string) ($claims['sub'] ?? '');
        $email = strtolower(trim((string) ($claims['email'] ?? '')));
        $provider = $claims['_auth_provider'] ?? 'neon_auth';

        if ($provider === 'local_jwt' && ctype_digit($sub)) {
            return User::with(['role', 'student', 'staff', 'profile'])->find((int) $sub);
        }

        $user = null;
        if ($sub !== '') {
            $user = User::with(['role', 'student', 'staff', 'profile'])
                ->where('neon_user_id', $sub)
                ->first();
        }

        if (!$user && $email !== '') {
            $user = User::with(['role', 'student', 'staff', 'profile'])
                ->where('email', $email)
                ->first();
            if ($user && $sub !== '' && !$user->neon_user_id) {
                $user->update(['neon_user_id' => $sub]);
            }
        }

        // Auto-provision authenticated Neon Auth user strictly as Student (never elevate role from token)
        if (!$user && $email !== '') {
            $studentRole = Role::where('slug', 'student')->first();
            if ($studentRole) {
                $user = User::create([
                    'role_id' => $studentRole->id,
                    'neon_user_id' => $sub !== '' ? $sub : null,
                    'name' => $claims['name'] ?? explode('@', $email)[0],
                    'email' => $email,
                    'email_verified_at' => now(),
                    'is_active' => true,
                    'last_login_at' => now(),
                ]);
                UserProfile::create(['user_id' => $user->id]);
                $user->load(['role', 'student', 'staff', 'profile']);
            }
        }

        return $user;
    }
}
