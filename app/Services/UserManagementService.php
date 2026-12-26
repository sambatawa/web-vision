<?php

namespace App\Services;

use App\Models\User;
use DomainException;

class UserManagementService
{
    public function listUsers(): array
    {
        return $this->formatUsers();
    }

    public function createUser(array $data): array
    {
        $nik = trim($data['nik']);
        $safeSlug = strtolower(preg_replace('/[^a-zA-Z0-9._-]/', '', $nik)) ?: 'user'.time();

        User::query()->create([
            'name' => trim($data['name']),
            'nik' => $nik,
            'email' => $safeSlug.'@sinarmeadow.local',
            'password' => $data['password'],
            'role' => $data['role'],
            'position' => trim($data['position']),
            'is_active' => $data['is_active'] ?? true,
        ]);

        return $this->formatUsers();
    }

    public function updateUser(User $user, array $data): array
    {
        $nik = trim($data['nik']);
        $safeSlug = strtolower(preg_replace('/[^a-zA-Z0-9._-]/', '', $nik)) ?: 'user'.$user->id;

        $payload = [
            'name' => trim($data['name']),
            'nik' => $nik,
            'email' => $safeSlug.'@sinarmeadow.local',
            'role' => $data['role'],
            'position' => trim($data['position']),
            'is_active' => true,
        ];

        if (! empty($data['password'])) {
            $payload['password'] = $data['password'];
        }

        $user->update($payload);

        return $this->formatUsers();
    }

    public function deleteUser(User $targetUser, ?User $actor): array
    {
        if ($actor?->id === $targetUser->id) {
            throw new DomainException('Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $targetUser->delete();

        return $this->formatUsers();
    }

    private function formatUsers(): array
    {
        return User::query()
            ->orderByRaw("CASE WHEN role = 'admin' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get()
            ->map(fn (User $u) => [
                'id' => (int) $u->id,
                'name' => $u->name,
                'nik' => $u->nik ?? '-',
                'role' => $u->role ?? 'operator',
                'position' => $u->position ?? 'Operator Line',
                'is_active' => (bool) ($u->is_active ?? true),
                'created_at' => $u->created_at?->format('d M Y') ?? '-',
                'created_at_iso' => $u->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();
    }
}
