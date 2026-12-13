<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use App\Models\UserProfile;
use App\Services\ActivityLogger;
use App\Services\NeonJwtVerifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function __construct(private readonly NeonJwtVerifier $jwt)
    {
    }

    public function login(Request $request): JsonResponse
    {
        if (!config('neon.enable_dev_auth')) {
            return response()->json([
                'message' => 'Direct password login is disabled. Use Neon Auth sign-in.',
            ], 403);
        }

        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::with('role:id,name,slug')
            ->select(['id', 'role_id', 'name', 'email', 'password', 'is_active'])
            ->where('email', strtolower($validated['email']))
            ->first();

        if (!$user || !$user->password || !Hash::check($validated['password'], $user->password)) {
            return response()->json(['message' => 'Invalid email or password.'], 401);
        }

        if (!$user->is_active) {
            return response()->json(['message' => 'Account is deactivated. Contact administrator.'], 403);
        }

        if ($user->isStudent()) {
            $user->load('student');
        } elseif ($user->isStaff()) {
            $user->load('staff');
        }

        $token = $this->jwt->issueLocalToken($user->id, $user->email, $user->roleSlug());
        $userId = $user->id;

        if (app()->runningUnitTests()) {
            $user->update(['last_login_at' => now()]);
        } else {
            dispatch(fn () => User::where('id', $userId)->update(['last_login_at' => now()]))->afterResponse();
        }

        ActivityLogger::log($user->id, 'auth.login', 'User signed in via JWT.', 'User', $user->id, [], $request);

        return response()->json([
            'data' => [
                'token' => $token,
                'user' => $this->formatUser($user),
            ],
        ]);
    }

    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'roll_number' => ['required', 'string', 'max:60', 'unique:students,roll_number'],
            'college_name' => ['required', 'string', 'max:255'],
            'department_name' => ['required', 'string', 'max:255'],
            'university_name' => ['required', 'string', 'max:255'],
            'academic_year' => ['required', 'string', 'max:30'],
        ]);

        $studentRole = Role::where('slug', 'student')->firstOrFail();

        $user = User::create([
            'role_id' => $studentRole->id,
            'name' => $validated['name'],
            'email' => strtolower($validated['email']),
            'password' => Hash::make($validated['password']),
            'is_active' => true,
            'last_login_at' => now(),
        ]);

        UserProfile::create([
            'user_id' => $user->id,
            'organization' => $validated['college_name'],
        ]);

        Student::create([
            'user_id' => $user->id,
            'roll_number' => $validated['roll_number'],
            'college_name' => $validated['college_name'],
            'department_name' => $validated['department_name'],
            'university_name' => $validated['university_name'],
            'academic_year' => $validated['academic_year'],
        ]);

        $user->load(['role', 'student', 'staff', 'profile']);
        $token = $this->jwt->issueLocalToken($user->id, $user->email, 'student');

        ActivityLogger::log($user->id, 'auth.register', 'New student account registered.', 'User', $user->id, [], $request);

        return response()->json([
            'data' => [
                'token' => $token,
                'user' => $this->formatUser($user),
            ],
        ], 201);
    }

    public function syncProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:150'],
            'roll_number' => ['required', 'string', 'max:60'],
            'college_name' => ['required', 'string', 'max:255'],
            'department_name' => ['required', 'string', 'max:255'],
            'university_name' => ['required', 'string', 'max:255'],
            'academic_year' => ['required', 'string', 'max:30'],
        ]);

        if (!empty($validated['name'])) {
            $user->update(['name' => $validated['name']]);
        }

        Student::updateOrCreate(
            ['user_id' => $user->id],
            [
                'roll_number' => $validated['roll_number'],
                'college_name' => $validated['college_name'],
                'department_name' => $validated['department_name'],
                'university_name' => $validated['university_name'],
                'academic_year' => $validated['academic_year'],
            ]
        );

        $user->load(['role:id,name,slug', 'student']);
        Cache::forget("auth_me_profile_{$user->id}");

        return response()->json(['data' => $this->formatUser($user)]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $formatted = Cache::remember("auth_me_profile_{$user->id}", 60, function () use ($user) {
            if ($user->isStudent()) {
                $user->loadMissing('student');
            } elseif ($user->isStaff()) {
                $user->loadMissing('staff');
            }
            return $this->formatUser($user);
        });

        return response()->json(['data' => $formatted]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user) {
            ActivityLogger::log($user->id, 'auth.logout', 'User signed out.', 'User', $user->id, [], $request);
        }

        return response()->json(['message' => 'Signed out successfully.']);
    }

    private function formatUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->roleSlug(),
            'role_name' => $user->role?->name,
            'is_active' => $user->is_active,
            'student' => $user->student ? [
                'id' => $user->student->id,
                'student_name' => $user->name,
                'roll_number' => $user->student->roll_number,
                'college_name' => $user->student->college_name,
                'department_name' => $user->student->department_name,
                'university_name' => $user->student->university_name,
                'academic_year' => $user->student->academic_year,
            ] : null,
            'staff' => $user->staff ? [
                'id' => $user->staff->id,
                'employee_code' => $user->staff->employee_code,
                'designation' => $user->staff->designation,
            ] : null,
        ];
    }
}
