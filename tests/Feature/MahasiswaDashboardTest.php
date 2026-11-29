<?php

namespace Tests\Feature;

use App\Enums\PengajuanStatus;
use App\Models\JenisBantuan;
use App\Models\Pengajuan;
use App\Models\PengajuanTimeline;
use App\Models\PeriodeBansos;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MahasiswaDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_dashboard_can_be_accessed_without_pengajuan(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Mahasiswa')
            ->assertSee('Belum ada pengajuan bantuan')
            ->assertDontSee('Riwayat Pengajuan');
    }

    public function test_student_dashboard_shows_progress_status_and_operator_notes(): void
    {
        $user = User::factory()->create();
        $operator = User::factory()->create(['name' => 'Operator Demo']);
        $periode = PeriodeBansos::create([
            'kode' => 'PB-2026',
            'nama' => 'Periode 2026',
            'tanggal_mulai' => '2026-01-01',
            'tanggal_selesai' => '2026-12-31',
            'aktif' => true,
        ]);
        $jenisBantuan = JenisBantuan::create([
            'kode' => 'UKT',
            'nama' => 'Bantuan UKT',
            'aktif' => true,
        ]);
        $pengajuan = Pengajuan::create([
            'user_id' => $user->id,
            'periode_bansos_id' => $periode->id,
            'jenis_bantuan_id' => $jenisBantuan->id,
            'nomor_pengajuan' => 'PGJ-DASHBOARD',
            'status' => PengajuanStatus::Revisi,
            'verification_score' => 75,
            'verification_notes' => 'Lengkapi dokumen KHS.',
            'verified_by' => $operator->id,
            'verified_at' => now(),
            'submitted_at' => now(),
        ]);
        PengajuanTimeline::create([
            'pengajuan_id' => $pengajuan->id,
            'status' => PengajuanStatus::Diajukan,
            'label' => 'Pengajuan diajukan',
            'description' => 'Mahasiswa mengirim pengajuan bantuan.',
            'occurred_at' => now()->subDay(),
        ]);
        PengajuanTimeline::create([
            'pengajuan_id' => $pengajuan->id,
            'status' => PengajuanStatus::Revisi,
            'label' => 'Revisi',
            'description' => 'Lengkapi dokumen KHS.',
            'occurred_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Progres Tahapan Mahasiswa')
            ->assertSee('PGJ-DASHBOARD')
            ->assertSee('Revisi')
            ->assertSee('Lengkapi dokumen KHS.')
            ->assertDontSee('Riwayat Pengajuan')
            ->assertSee('Bantuan UKT')
            ->assertSee('1 dari 3 tahap selesai')
            ->assertSee('Pengajuan beasiswa sudah dikirim.')
            ->assertDontSee('Skor Verifikasi');

        $pengajuan->update(['status' => PengajuanStatus::Draft, 'submitted_at' => null]);
        $this->get(route('dashboard'))->assertOk()
            ->assertSee('0 dari 3 tahap selesai')
            ->assertSee('Pengajuan masih berupa draft dan belum dikirim.');

        foreach ([PengajuanStatus::Diajukan, PengajuanStatus::Disetujui, PengajuanStatus::Disalurkan, PengajuanStatus::Ditolak] as $status) {
            $pengajuan->update(['status' => $status, 'submitted_at' => now()]);
            $this->get(route('dashboard'))->assertOk()
                ->assertSee('1 dari 3 tahap selesai')
                ->assertSee($status->label());
        }
    }

    public function test_checklist_tracks_profile_and_each_required_document(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('dashboard'))->assertOk()
            ->assertSee('0 dari 3 tahap selesai')
            ->assertSee('Belum diisi: NIK, NIM, Nama lengkap, Nama bank, Nomor rekening.')
            ->assertSee('data-step="1" data-complete="false"', false)
            ->assertSee('data-step="2" data-complete="false"', false)
            ->assertSee('data-step="3" data-complete="false"', false);

        $user->mahasiswaProfile()->create([
            'nama_lengkap' => 'Mahasiswa Uji', 'nik' => '9100000000000001',
            'nim' => 'MHS-CHECKLIST', 'nama_bank' => 'Bank Papua', 'nomor_rekening' => '123456789',
        ]);
        $user->unsetRelation('mahasiswaProfile');
        $this->get(route('dashboard'))->assertOk()
            ->assertSee('1 dari 3 tahap selesai')
            ->assertSee('data-step="1" data-complete="true"', false);

        foreach (\App\Enums\StudentDocumentType::required() as $type) {
            $user->mahasiswaDocuments()->create([
                'document_type' => $type, 'file_path' => 'test/'.$type->value.'.pdf',
                'original_name' => $type->value.'.pdf', 'mime_type' => 'application/pdf', 'file_size' => 100,
            ]);
        }
        $user->unsetRelation('mahasiswaDocuments');
        $this->get(route('dashboard'))->assertOk()
            ->assertSee('2 dari 3 tahap selesai')
            ->assertSee('data-step="2" data-complete="true"', false)
            ->assertSee('data-step="3" data-complete="false"', false);

        $user->mahasiswaDocuments()->where('document_type', 'khs')->delete();
        $user->unsetRelation('mahasiswaDocuments');
        $this->get(route('dashboard'))->assertOk()
            ->assertSee('1 dari 3 tahap selesai')->assertSee('Belum diunggah: Kartu Hasil Studi (KHS).');
    }

    public function test_student_dashboard_only_shows_authenticated_user_submission(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $periode = PeriodeBansos::create([
            'kode' => 'PB-2026',
            'nama' => 'Periode 2026',
            'tanggal_mulai' => '2026-01-01',
            'tanggal_selesai' => '2026-12-31',
            'aktif' => true,
        ]);
        $jenisBantuan = JenisBantuan::create([
            'kode' => 'UKT',
            'nama' => 'Bantuan UKT',
            'aktif' => true,
        ]);
        Pengajuan::create([
            'user_id' => $otherUser->id,
            'periode_bansos_id' => $periode->id,
            'jenis_bantuan_id' => $jenisBantuan->id,
            'nomor_pengajuan' => 'PGJ-OTHER',
            'status' => PengajuanStatus::Diajukan,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('PGJ-OTHER');
    }
}
