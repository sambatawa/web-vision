<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuthPasswordService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class LoginPasswordController extends Controller
{
    public function __construct(private readonly AuthPasswordService $authPasswordService)
    {
    }

    public function create(): Response
    {
        return Inertia::render('Auth/Login', [
            'canResetPassword' => Route::has('password.request'),
            'status' => session('status'),
            'initialMode' => 'change-password',
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nik' => ['required', 'string', 'max:50'],
            'reset_code' => ['required', 'string', 'regex:/^\d{6}$/'],
            'new_password' => ['required', 'string', 'max:100', 'confirmed', Password::defaults()],
        ], [
            'reset_code.required' => 'Kode reset wajib diisi.',
            'reset_code.regex' => 'Kode reset harus berupa 6 digit angka.',
            'new_password.min' => 'Kata sandi baru minimal 8 karakter.',
            'new_password.confirmed' => 'Konfirmasi kata sandi baru tidak sesuai.',
        ]);

        $this->authPasswordService->changePasswordByNik(
            $validated['nik'],
            $validated['reset_code'],
            $validated['new_password']
        );

        Log::channel('security')->warning('password.reset_completed', [
            'nik' => trim($validated['nik']),
            'ip' => $request->ip(),
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Kata sandi berhasil diperbarui. Silakan masuk menggunakan kata sandi baru.',
        ]);
    }
}
