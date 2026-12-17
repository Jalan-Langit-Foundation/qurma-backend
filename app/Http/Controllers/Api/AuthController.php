<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\TermsAcceptance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $user = DB::transaction(function () use ($validated, $request) {
            $user = new User();

            $user->forceFill([
                'name'           => $validated['name'],
                'email'          => $validated['email'],
                'phone'          => $validated['phone'],
                'password'       => $validated['password'],
                'role'           => 'user',
                'account_status' => 'unpaid',
            ])->save();

            TermsAcceptance::create([
                'user_id'                 => $user->id,
                'terms_version'           => $validated['terms_version'],
                'terms_accepted'          => true,
                'sedekah_transfer_consent' => true,
                'accepted_at'             => now(),
                'client_accepted_at'      => isset($validated['terms_accepted_at'])
                    ? Carbon::parse($validated['terms_accepted_at'])
                        ->setTimezone(config('app.timezone'))
                    : null,
                'ip_address'              => $request->ip(),
                'user_agent'              => Str::limit(
                    (string) $request->userAgent(),
                    255,
                    ''
                ),
            ]);

            return $user;
        });

        return response()->json([
            'success' => true,
            'message' => 'Registrasi berhasil',
            'data' => [
                'token' => $user->createToken('auth_token')->plainTextToken,
                'user'  => $this->userData($user),
            ],
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = User::whereRaw('LOWER(email) = ?', [$data['email']])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Email atau password salah',
            ], 401);
        }

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil',
            'data' => [
                'token' => $user->createToken('auth_token')->plainTextToken,
                'user'  => $this->userData($user),
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil',
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Data profil',
            'data' => [
                'user' => $this->userData($request->user()),
            ],
        ]);
    }

    private function userData(User $user): array
    {
        return [
            'id'              => $user->id,
            'name'            => $user->name,
            'email'           => $user->email,
            'phone'           => $user->phone,
            'role'            => $user->role,
            'account_status'  => $user->account_status,
            'participant_code' => $user->savings()
                ->latest('id')
                ->value('code'),
        ];
    }
}
