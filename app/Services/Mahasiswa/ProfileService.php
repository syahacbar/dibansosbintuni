<?php

namespace App\Services\Mahasiswa;

use App\Models\MahasiswaProfile;
use App\Models\ProgramStudi;
use App\Models\User;

class ProfileService
{
    public function getOrCreateForUser(User $user): MahasiswaProfile
    {
        return MahasiswaProfile::firstOrCreate(
            ['user_id' => $user->id],
            ['nama_lengkap' => $user->name],
        );
    }

    public function update(User $user, array $data): MahasiswaProfile
    {
        $profile = $this->getOrCreateForUser($user);
        if (! empty($data['program_studi_id'])) {
            $programStudi = ProgramStudi::with('fakultas.perguruanTinggi')->findOrFail($data['program_studi_id']);
            $data['program_studi_nama'] = $programStudi->nama;
            $data['fakultas_nama'] = $programStudi->fakultas?->nama;
            $data['perguruan_tinggi_nama'] = $programStudi->fakultas?->perguruanTinggi?->nama;
        }
        $profile->update($data);

        return $profile->refresh();
    }
}
