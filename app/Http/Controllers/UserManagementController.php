<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuthPasswordService;
use App\Services\UserManagementService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class UserManagementController extends Controller
{
    public function __construct(private readonly UserManagementService $userService)
    {
    }

    public function index(): Response
    {
        return Inertia::render('Inspection/Users');
    }

    public function list(): JsonResponse
    {
        return response()
            ->json(['users' => $this->userService->listUsers()])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'nik' => ['required', 'string', 'max:50', 'unique:users,nik'],
            'password' => ['required', 'string', 'max:100', Password::defaults()],
            'role' => ['required', Rule::in(['admin', 'operator'])],
            'position' => ['required', 'string', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'nik.unique' => 'NIK sudah terdaftar.',
            'password.min' => 'Kata sandi minimal 8 karakter (huruf dan angka).',
        ]);

        $users = $this->userService->createUser($validated);

        Log::channel('security')->info('user.created', [
            'actor_id' => $request->user()?->id,
            'actor_nik' => $request->user()?->nik,
            'target_nik' => $validated['nik'],
            'target_role' => $validated['role'],
            'ip' => $request->ip(),
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Pengguna baru berhasil ditambahkan.',
            'users' => $users,
        ], 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'nik' => ['required', 'string', 'max:50', Rule::unique('users', 'nik')->ignore($user->id)],
            'password' => ['nullable', 'string', 'max:100', Password::defaults()],
            'role' => ['required', Rule::in(['admin', 'operator'])],
            'position' => ['required', 'string', 'max:100'],
        ], [
            'nik.unique' => 'NIK sudah digunakan oleh akun lain.',
            'password.min' => 'Kata sandi baru minimal 8 karakter (huruf dan angka).',
        ]);

        $users = $this->userService->updateUser($user, $validated);

        Log::channel('security')->info('user.updated', [
            'actor_id' => $request->user()?->id,
            'actor_nik' => $request->user()?->nik,
            'target_id' => $user->id,
            'target_nik' => $validated['nik'],
            'password_changed' => ! empty($validated['password']),
            'ip' => $request->ip(),
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Data pengguna berhasil diperbarui.',
            'users' => $users,
        ]);
    }

    public function generateResetCode(Request $request, User $user, AuthPasswordService $authPasswordService): JsonResponse
    {
        $result = $authPasswordService->generateResetCode($user);

        Log::channel('security')->warning('password.reset_code_generated', [
            'actor_id' => $request->user()?->id,
            'actor_nik' => $request->user()?->nik,
            'target_id' => $user->id,
            'target_nik' => $user->nik,
            'ip' => $request->ip(),
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Kode reset kata sandi berhasil dibuat.',
            ...$result,
        ]);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        $targetSnapshot = ['target_id' => $user->id, 'target_nik' => $user->nik];

        try {
            $users = $this->userService->deleteUser($user, $request->user());
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        Log::channel('security')->warning('user.deleted', [
            'actor_id' => $request->user()?->id,
            'actor_nik' => $request->user()?->nik,
            ...$targetSnapshot,
            'ip' => $request->ip(),
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Akun pengguna berhasil dihapus.',
            'users' => $users,
        ]);
    }
}
