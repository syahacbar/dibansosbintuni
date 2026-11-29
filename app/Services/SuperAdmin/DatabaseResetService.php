<?php

namespace App\Services\SuperAdmin;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DatabaseResetService
{
    public const OPTIONS = [
        'mahasiswa_profiles' => 'Biodata mahasiswa',
        'mahasiswa_documents' => 'Berkas mahasiswa',
        'pengajuans' => 'Pengajuan beasiswa',
        'pengajuan_timelines' => 'Riwayat tahapan pengajuan',
        'pengajuan_verifications' => 'Hasil verifikasi pengajuan',
        'student_accounts' => 'Akun mahasiswa',
    ];

    private function students()
    {
        return User::role('Mahasiswa')->whereDoesntHave('roles', fn ($query) => $query->where('name', '!=', 'Mahasiswa'));
    }

    public function plan(array $selected): array
    {
        if (array_diff($selected, array_keys(self::OPTIONS))) {
            throw ValidationException::withMessages(['tables' => 'Pilihan data tidak diizinkan.']);
        }
        if (in_array('student_accounts', $selected, true)) {
            $selected = array_keys(self::OPTIONS);
        }
        if (in_array('pengajuans', $selected, true)) {
            $selected = array_unique([...$selected, 'pengajuan_timelines', 'pengajuan_verifications']);
        }
        $rows = [];
        foreach (self::OPTIONS as $key => $label) {
            if (! in_array($key, $selected, true)) {
                continue;
            }
            $ids = $key === 'student_accounts' ? $this->students()->orderBy('id')->pluck('id')->all() : DB::table($key)->orderBy('id')->pluck('id')->all();
            $rows[$key] = ['label' => $label, 'count' => count($ids), 'signature' => hash('sha256', json_encode($ids))];
        }

        return $rows;
    }

    public function reset(array $selected, array $expected): void
    {
        DB::transaction(function () use ($selected, $expected) {
            // Lock account rows before checking the reviewed selection.
            User::orderBy('id')->lockForUpdate()->get(['id']);
            $plan = $this->plan($selected);
            if ($plan !== $expected) {
                throw ValidationException::withMessages(['tables' => 'Data berubah sejak pratinjau. Silakan tinjau kembali sebelum reset.']);
            }
            foreach (['pengajuan_verifications', 'pengajuan_timelines', 'pengajuans', 'mahasiswa_documents', 'mahasiswa_profiles'] as $table) {
                if (isset($plan[$table])) {
                    DB::table($table)->delete();
                }
            }
            if (isset($plan['student_accounts'])) {
                $students = $this->students()->get();
                foreach ($students as $student) {
                    DB::table('sessions')->where('user_id', $student->id)->delete();
                    DB::table('password_reset_tokens')->where('email', $student->email)->delete();
                    $student->delete();
                }
            }
        });
    }
}
