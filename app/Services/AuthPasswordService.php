<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthPasswordService
{
    public const RESET_CODE_TTL_MINUTES = 15;

    /**
     * Generate a one-time 6-digit reset code for an operator/user (issued by Admin).
     *
     * @return array{code: string, expires_in_minutes: int, nik: string, name: string}
     */
    public function generateResetCode(User $user): array
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            [
                'token' => Hash::make($code),
                'created_at' => now(),
            ]
        );

        return [
            'code' => $code,
            'expires_in_minutes' => self::RESET_CODE_TTL_MINUTES,
            'nik' => (string) $user->nik,
            'name' => (string) $user->name,
        ];
    }

    public function changePasswordByNik(string $nik, string $resetCode, string $newPassword): void
    {
        $user = User::query()->where('nik', trim($nik))->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'nik' => ['NIK tidak ditemukan.'],
            ]);
        }

        if ($user->is_active === false) {
            throw ValidationException::withMessages([
                'nik' => ['Akun ini sedang nonaktif. Hubungi admin.'],
            ]);
        }

        $record = DB::table('password_reset_tokens')
            ->where('email', $user->email)
            ->first();

        $isExpired = ! $record || ! $record->created_at
            || Carbon::parse($record->created_at)->lt(now()->subMinutes(self::RESET_CODE_TTL_MINUTES));

        if ($isExpired || ! Hash::check(trim($resetCode), (string) $record->token)) {
            throw ValidationException::withMessages([
                'reset_code' => ['Kode reset tidak valid atau sudah kedaluwarsa. Minta kode baru ke Admin.'],
            ]);
        }

        if (Hash::check($newPassword, (string) $user->password)) {
            throw ValidationException::withMessages([
                'new_password' => ['Kata sandi baru tidak boleh sama dengan kata sandi lama.'],
            ]);
        }

        $user->forceFill([
            'password' => Hash::make($newPassword),
        ])->save();

        DB::table('password_reset_tokens')
            ->where('email', $user->email)
            ->delete();
    }
}
