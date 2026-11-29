<?php

namespace Tests\Feature;

use App\Enums\PengajuanStatus;
use App\Models\JenisBantuan;
use App\Models\Pengajuan;
use App\Models\PeriodeBansos;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MahasiswaPengajuanTest extends TestCase
{
    use RefreshDatabase;

    private function prepareApplication(User $user): array
    {
        $periode = PeriodeBansos::create(['kode' => 'PB-TEST', 'nama' => 'Periode Uji', 'tanggal_mulai' => today()->subDay(), 'tanggal_selesai' => today()->addDay(), 'aktif' => true]);
        $type = JenisBantuan::create(['kode' => 'UKT', 'nama' => 'Beasiswa', 'aktif' => true]);
        $user->mahasiswaProfile()->create(['nik' => '9104010101010099', 'nim' => '20269999', 'nama_lengkap' => $user->name, 'nama_bank' => 'Bank Papua', 'nomor_rekening' => '1234567890']);
        foreach (\App\Enums\StudentDocumentType::required() as $document) {
            $user->mahasiswaDocuments()->create(['document_type' => $document, 'file_path' => 'dummy/test.pdf', 'original_name' => 'test.pdf', 'mime_type' => 'application/pdf', 'file_size' => 100]);
        }

        return [$periode, $type];
    }

    public function test_pengajuan_pages_can_be_accessed(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get(route('mahasiswa.pengajuan.index'))->assertOk()->assertSee('Ajukan Beasiswa')
            ->assertDontSee('name="periode_bansos_id"', false)->assertDontSee('name="jenis_bantuan_id"', false);
        $this->get(route('mahasiswa.pengajuan.create'))->assertRedirect(route('mahasiswa.pengajuan.index'));
        $this->post(route('mahasiswa.pengajuan.store'))->assertSessionHas('error');
        $this->assertDatabaseCount('pengajuans', 0);
    }

    public function test_student_applies_once_without_selecting_period_or_type(): void
    {
        $user = User::factory()->create();
        [$periode, $type] = $this->prepareApplication($user);
        $this->actingAs($user)->post(route('mahasiswa.pengajuan.store'), ['periode_bansos_id' => 999, 'jenis_bantuan_id' => 999])->assertRedirect();
        $pengajuan = Pengajuan::sole();
        $this->assertSame(PengajuanStatus::Diajukan, $pengajuan->status);
        $this->assertSame($periode->id, $pengajuan->periode_bansos_id);
        $this->assertSame($type->id, $pengajuan->jenis_bantuan_id);
        $this->assertNotNull($pengajuan->submitted_at);
        $this->post(route('mahasiswa.pengajuan.store'))->assertRedirect(route('mahasiswa.pengajuan.show', $pengajuan));
        $this->assertDatabaseCount('pengajuans', 1);
        $this->get(route('mahasiswa.pengajuan.index'))->assertOk()->assertDontSee('>Ajukan Beasiswa</button>', false);
        $this->assertSame(1, $pengajuan->timelines()->where('status', 'diajukan')->count());

        foreach ([PengajuanStatus::Draft, PengajuanStatus::Revisi, PengajuanStatus::Ditolak, PengajuanStatus::Disalurkan] as $status) {
            $pengajuan->update(['status' => $status]);
            $this->post(route('mahasiswa.pengajuan.store'))->assertRedirect(route('mahasiswa.pengajuan.show', $pengajuan));
            $this->assertDatabaseCount('pengajuans', 1);
        }
    }

    public function test_no_application_is_created_when_configuration_is_unavailable(): void
    {
        $user = User::factory()->create();
        [$periode, $type] = $this->prepareApplication($user);
        $periode->update(['aktif' => false]);
        $this->actingAs($user)->post(route('mahasiswa.pengajuan.store'))->assertSessionHas('error');
        $this->assertDatabaseCount('pengajuans', 0);
        $periode->update(['aktif' => true]);
        JenisBantuan::create(['kode' => 'OTHER', 'nama' => 'Bantuan Lain', 'aktif' => true]);
        $this->post(route('mahasiswa.pengajuan.store'))->assertSessionHas('error');
        $this->assertDatabaseCount('pengajuans', 0);
    }

    public function test_student_can_resubmit_revisi_pengajuan(): void
    {
        $user = User::factory()->create();
        $periode = PeriodeBansos::create([
            'kode' => 'PB-2026-REV',
            'nama' => 'Periode 2026',
            'tanggal_mulai' => '2026-01-01',
            'tanggal_selesai' => '2026-12-31',
            'aktif' => true,
        ]);
        $jenisBantuan = JenisBantuan::create([
            'kode' => 'UKT-REV',
            'nama' => 'Bantuan UKT',
            'aktif' => true,
        ]);

        \App\Models\MahasiswaProfile::create([
            'user_id' => $user->id,
            'nik' => '9104010101010098',
            'nim' => '20269998',
            'nama_lengkap' => $user->name,
            'nama_bank' => 'Bank Papua',
            'nomor_rekening' => '1234567890',
        ]);

        foreach (\App\Enums\StudentDocumentType::required() as $type) {
            \App\Models\MahasiswaDocument::create([
                'user_id' => $user->id,
                'document_type' => $type->value,
                'file_path' => 'dummy/'.$type->value.'.txt',
                'original_name' => $type->value.'.txt',
                'mime_type' => 'text/plain',
                'file_size' => 100,
            ]);
        }

        $pengajuan = Pengajuan::create([
            'user_id' => $user->id,
            'periode_bansos_id' => $periode->id,
            'jenis_bantuan_id' => $jenisBantuan->id,
            'nomor_pengajuan' => 'PGJ-REV-001',
            'status' => PengajuanStatus::Revisi,
            'verification_notes' => 'Tolong perbarui KHS',
        ]);

        $this->actingAs($user)
            ->get(route('mahasiswa.pengajuan.edit', $pengajuan))
            ->assertRedirect(route('mahasiswa.pengajuan.show', $pengajuan));

        $this->actingAs($user)
            ->post(route('mahasiswa.pengajuan.submit', $pengajuan))
            ->assertRedirect(route('mahasiswa.pengajuan.show', $pengajuan))
            ->assertSessionHas('success');

        $pengajuan->refresh();

        $this->assertSame(PengajuanStatus::Diajukan, $pengajuan->status);
    }

    public function test_student_cannot_access_other_student_pengajuan(): void
    {
        $owner = User::factory()->create();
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
        $pengajuan = Pengajuan::create([
            'user_id' => $owner->id,
            'periode_bansos_id' => $periode->id,
            'jenis_bantuan_id' => $jenisBantuan->id,
            'nomor_pengajuan' => 'PGJ-TEST',
            'status' => PengajuanStatus::Draft,
        ]);

        $this->actingAs($otherUser)
            ->get(route('mahasiswa.pengajuan.show', $pengajuan))
            ->assertForbidden();
    }
}
