<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class UserService
{
    /**
     * Paginate staff accounts with their linked doctor.
     *
     * @return LengthAwarePaginator<int, User>
     */
    public function listPaginated(): LengthAwarePaginator
    {
        return User::query()
            ->with('doctor')
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();
    }

    /**
     * Create a staff account.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): User
    {
        $data = $this->normalize($data);

        $this->ensureDoctorIsUnlinked($data);

        return User::create($data);
    }

    /**
     * Update a staff account. A blank password leaves the current one in place.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(User $user, array $data): User
    {
        if (array_key_exists('password', $data) && blank($data['password'])) {
            unset($data['password']);
        }

        $data = $this->normalize($data, $user);

        $this->ensureDoctorIsUnlinked($data, $user);

        $user->update($data);

        return $user;
    }

    /**
     * Convert the role input to the enum and clear the doctor link unless the
     * account is a doctor.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function normalize(array $data, ?User $user = null): array
    {
        if (array_key_exists('peran', $data)) {
            $data['peran'] = UserRole::tryFrom((string) $data['peran']);
        }

        $peran = $data['peran'] ?? $user?->peran;

        if ($peran !== UserRole::Doctor) {
            $data['id_dokter'] = null;
        }

        return $data;
    }

    /**
     * A doctor record can only be linked to one staff account at a time.
     *
     * @param  array<string, mixed>  $data
     */
    protected function ensureDoctorIsUnlinked(array $data, ?User $ignoreUser = null): void
    {
        $idDokter = $data['id_dokter'] ?? null;

        if (($data['peran'] ?? null) !== UserRole::Doctor || $idDokter === null) {
            return;
        }

        $taken = User::query()
            ->where('id_dokter', $idDokter)
            ->when($ignoreUser !== null, fn ($query) => $query->whereKeyNot($ignoreUser->id))
            ->exists();

        if ($taken) {
            throw ValidationException::withMessages([
                'id_dokter' => 'Dokter tersebut sudah terhubung dengan akun pengguna lain.',
            ]);
        }
    }
}
