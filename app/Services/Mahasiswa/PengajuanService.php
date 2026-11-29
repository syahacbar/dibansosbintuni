<?php

namespace App\Services\Mahasiswa;

use App\Enums\PengajuanStatus;
use App\Models\Pengajuan;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class PengajuanService
{
    public function paginateForUser(User $user): LengthAwarePaginator
    {
        return $user->pengajuans()
            ->with(['periodeBansos', 'jenisBantuan'])
            ->latest()
            ->paginate(10);
    }

    public function apply(User $user): Pengajuan
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($user) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $existing = $user->pengajuans()->latest('id')->first();
            if ($existing) {
                return $existing;
            }
            $this->ensurePrerequisitesMet($user);
            $periode = \App\Models\PeriodeBansos::where('aktif', true)
                ->whereDate('tanggal_mulai', '<=', today())->whereDate('tanggal_selesai', '>=', today())
                ->orderByDesc('tanggal_mulai')->orderByDesc('id')->first();
            $types = \App\Models\JenisBantuan::where('aktif', true)->limit(2)->get();
            if (! $periode || $types->count() !== 1) {
                throw new \InvalidArgumentException('Pengajuan belum tersedia. Hubungi operator untuk memastikan periode dibuka dan satu jenis bantuan diaktifkan.');
            }
            $pengajuan = $this->createDraft($user, [
                'periode_bansos_id' => $periode->id,
                'jenis_bantuan_id' => $types->first()->id,
            ]);

            return $this->submit($pengajuan);
        });
    }

    public function createDraft(User $user, array $data): Pengajuan
    {
        $pengajuan = Pengajuan::create([
            ...$data,
            'user_id' => $user->id,
            'nomor_pengajuan' => $this->generateNumber(),
            'status' => PengajuanStatus::Draft,
        ]);

        $this->recordTimeline(
            $pengajuan,
            PengajuanStatus::Draft,
            'Draft dibuat',
            'Pengajuan bantuan dibuat sebagai draft.',
        );

        return $pengajuan;
    }

    public function updateDraft(Pengajuan $pengajuan, array $data): Pengajuan
    {
        if (! $pengajuan->canBeEdited()) {
            return $pengajuan;
        }

        $pengajuan->update($data);

        return $pengajuan->refresh();
    }

    public function submit(Pengajuan $pengajuan): Pengajuan
    {
        if (! $pengajuan->canBeSubmitted()) {
            return $pengajuan;
        }

        $this->ensurePrerequisitesMet($pengajuan->user);

        $wasRevisi = $pengajuan->isRevisi();

        $pengajuan->update([
            'status' => PengajuanStatus::Diajukan,
            'submitted_at' => now(),
        ]);

        $label = $wasRevisi ? 'Pengajuan dikirim ulang' : 'Pengajuan diajukan';
        $description = $wasRevisi
            ? 'Mahasiswa memperbarui dokumen/data dan mengirim ulang pengajuan.'
            : 'Mahasiswa mengirim pengajuan bantuan.';

        $this->recordTimeline(
            $pengajuan,
            PengajuanStatus::Diajukan,
            $label,
            $description,
        );

        return $pengajuan->refresh();
    }

    public function getMissingPrerequisites(User $user): array
    {
        $readiness = $this->readiness($user);
        $missing = [];
        if ($readiness['profile_missing']) {
            $missing[] = 'Data Profil Mahasiswa belum lengkap (NIK, NIM, Bank, dll)';
        }
        foreach ($readiness['documents_missing'] as $label) {
            $missing[] = "Dokumen {$label} belum diunggah";
        }

        return $missing;
    }

    public function readiness(User $user): array
    {
        $user->load(['mahasiswaProfile', 'mahasiswaDocuments']);
        $profile = $user->mahasiswaProfile;
        $fields = ['nik' => 'NIK', 'nim' => 'NIM', 'nama_lengkap' => 'Nama lengkap', 'nama_bank' => 'Nama bank', 'nomor_rekening' => 'Nomor rekening'];
        $profileMissing = [];
        foreach ($fields as $field => $label) {
            if (! $profile?->{$field}) {
                $profileMissing[] = $label;
            }
        }
        $uploadedTypes = $user->mahasiswaDocuments->pluck('document_type')->map(fn ($type) => $type->value)->all();
        $documentsMissing = [];
        foreach (\App\Enums\StudentDocumentType::required() as $type) {
            if (! in_array($type->value, $uploadedTypes, true)) {
                $documentsMissing[] = $type->label();
            }
        }

        return ['profile_missing' => $profileMissing, 'documents_missing' => $documentsMissing];
    }

    private function ensurePrerequisitesMet(User $user): void
    {
        $missing = $this->getMissingPrerequisites($user);
        if (! empty($missing)) {
            throw new \InvalidArgumentException('Persyaratan pengajuan belum lengkap: '.implode(', ', $missing));
        }
    }

    private function generateNumber(): string
    {
        do {
            $number = 'PGJ-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (Pengajuan::where('nomor_pengajuan', $number)->exists());

        return $number;
    }

    private function recordTimeline(Pengajuan $pengajuan, PengajuanStatus $status, string $label, string $description): void
    {
        $pengajuan->timelines()->create([
            'status' => $status,
            'label' => $label,
            'description' => $description,
            'occurred_at' => now(),
        ]);
    }
}
