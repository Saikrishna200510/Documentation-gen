<?php

namespace App\Http\Middleware;

use App\Models\Role;
use App\Models\User;
use App\Models\UserProfile;
use App\Services\NeonJwtVerifier;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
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

    public static function forgetUserCache(User $user): void
    {
        Cache::forget("auth_user_local_{$user->id}");
        if ($user->neon_user_id) {
            Cache::forget('auth_user_neon_' . md5($user->neon_user_id . '|' . strtolower($user->email)));
        }
        Cache::forget('auth_user_neon_' . md5('|' . strtolower($user->email)));
    }

    private function hydrateCachedUser(array $data): User
    {
        $user = new User();
        $user->forceFill([
            'id' => $data['id'],
            'role_id' => $data['role_id'],
            'neon_user_id' => $data['neon_user_id'] ?? null,
            'name' => $data['name'],
            'email' => $data['email'],
            'is_active' => (bool) $data['is_active'],
        ]);
        $user->exists = true;

        $role = new Role();
        $role->forceFill([
            'id' => $data['role_id'],
            'name' => $data['role_name'] ?? 'Student',
            'slug' => $data['role_slug'] ?? 'student',
        ]);
        $role->exists = true;
        $user->setRelation('role', $role);

        return $user;
    }

    private function serializeUserForCache(User $user): array
    {
        return [
            'id' => $user->id,
            'role_id' => $user->role_id,
            'neon_user_id' => $user->neon_user_id,
            'name' => $user->name,
            'email' => $user->email,
            'is_active' => (bool) $user->is_active,
            'role_name' => $user->role?->name ?? 'Student',
            'role_slug' => $user->role?->slug ?? 'student',
        ];
    }

    private function resolveUser(array $claims): ?User
    {
        $sub = (string) ($claims['sub'] ?? '');
        $email = strtolower(trim((string) ($claims['email'] ?? '')));
        $provider = $claims['_auth_provider'] ?? 'neon_auth';

        if ($provider === 'local_jwt' && ctype_digit($sub)) {
            $cacheKey = "auth_user_local_{$sub}";
            $cached = !app()->runningUnitTests() ? Cache::get($cacheKey) : null;
            if (is_array($cached) && isset($cached['id'])) {
                return $this->hydrateCachedUser($cached);
            }
            $user = User::with('role:id,name,slug')
                ->select(['id', 'role_id', 'neon_user_id', 'name', 'email', 'is_active'])
                ->find((int) $sub);
            if ($user) {
                Cache::put($cacheKey, $this->serializeUserForCache($user), 60);
            }
            return $user;
        }

        $neonCacheKey = 'auth_user_neon_' . md5($sub . '|' . $email);
        $cached = !app()->runningUnitTests() ? Cache::get($neonCacheKey) : null;
        if (is_array($cached) && isset($cached['id'])) {
            return $this->hydrateCachedUser($cached);
        }

        $user = null;
        if ($sub !== '') {
            $user = User::with('role:id,name,slug')
                ->select(['id', 'role_id', 'neon_user_id', 'name', 'email', 'is_active'])
                ->where('neon_user_id', $sub)
                ->first();
        }

        if (!$user && $email !== '') {
            $user = User::with('role:id,name,slug')
                ->select(['id', 'role_id', 'neon_user_id', 'name', 'email', 'is_active'])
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
                $user->load('role:id,name,slug');
            }
        }

        if ($user) {
            Cache::put($neonCacheKey, $this->serializeUserForCache($user), 60);
        }

        return $user;
    }
}
