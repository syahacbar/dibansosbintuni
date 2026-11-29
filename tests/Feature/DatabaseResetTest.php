<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SuperAdmin\DatabaseResetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DatabaseResetTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['Super Admin', 'Mahasiswa', 'Operator'] as $role) {
            Role::create(['name' => $role, 'guard_name' => 'web']);
        }
        $this->admin = User::factory()->create(['password' => bcrypt('reset-test-password')]);
        $this->admin->assignRole('Super Admin');
        $this->student = User::factory()->create();
        $this->student->assignRole('Mahasiswa');
        $this->student->mahasiswaProfile()->create(['nama_lengkap' => 'Mahasiswa Uji']);
        $this->student->mahasiswaDocuments()->create(['document_type' => 'ktp', 'file_path' => 'dummy/ktp.pdf', 'original_name' => 'ktp.pdf', 'file_size' => 100, 'mime_type' => 'application/pdf']);
        $period = \App\Models\PeriodeBansos::create(['kode' => 'RESET', 'nama' => 'Periode Uji', 'tanggal_mulai' => today(), 'tanggal_selesai' => today()->addMonth(), 'aktif' => true]);
        $type = \App\Models\JenisBantuan::create(['kode' => 'RESET', 'nama' => 'Beasiswa', 'aktif' => true]);
        $application = $this->student->pengajuans()->create(['periode_bansos_id' => $period->id, 'jenis_bantuan_id' => $type->id, 'nomor_pengajuan' => 'RESET-001', 'status' => 'diajukan']);
        $application->timelines()->create(['status' => 'diajukan', 'label' => 'Diajukan', 'occurred_at' => now()]);
        DB::table('pengajuan_verifications')->insert(['pengajuan_id' => $application->id, 'layer' => 'operator', 'decision' => 'disetujui', 'verified_at' => now()]);
    }

    private function preview(array $tables): string
    {
        $this->actingAs($this->admin)->post(route('super-admin.database-reset.preview'), ['tables' => $tables])
            ->assertRedirect(route('super-admin.database-reset.review'));
        $this->get(route('super-admin.database-reset.review'))->assertOk()->assertSee('Tinjau Reset Data');

        return session('database_reset.token');
    }

    private function execute(string $token, array $extra = [])
    {
        return $this->delete(route('super-admin.database-reset.destroy'), array_merge(['token' => $token, 'password' => 'reset-test-password', 'confirmation' => 'RESET DATA'], $extra));
    }

    public function test_only_super_admin_can_access_every_reset_endpoint(): void
    {
        $this->actingAs($this->student);
        $this->get(route('super-admin.database-reset.index'))->assertForbidden();
        $this->get(route('super-admin.database-reset.review'))->assertForbidden();
        $this->post(route('super-admin.database-reset.preview'), ['tables' => ['pengajuans']])->assertForbidden();
        $this->delete(route('super-admin.database-reset.destroy'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('super-admin.database-reset.index'))->assertOk()->assertSee('Reset Database');
        $this->assertDatabaseCount('pengajuans', 1);
    }

    public function test_master_tables_and_empty_selection_are_rejected(): void
    {
        $this->actingAs($this->admin);
        foreach ([[], ['users'], ['periode_bansos'], ['roles'], ['system_settings']] as $tables) {
            $this->post(route('super-admin.database-reset.preview'), ['tables' => $tables])->assertSessionHasErrors();
        }
        $this->assertDatabaseCount('periode_bansos', 1);
        $this->assertDatabaseCount('users', 2);
    }

    public function test_preview_does_not_delete_and_execution_requires_password_and_confirmation(): void
    {
        $token = $this->preview(['pengajuans']);
        $this->assertDatabaseCount('pengajuans', 1);
        $this->execute($token, ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->execute($token, ['confirmation' => 'WRONG'])->assertSessionHasErrors('confirmation');
        $this->assertDatabaseCount('pengajuans', 1);
    }

    public function test_reset_applications_clears_dependencies_and_preserves_profiles_documents_and_master(): void
    {
        $token = $this->preview(['pengajuans']);
        $this->get(route('super-admin.database-reset.review'))->assertSee('Hasil verifikasi pengajuan');
        $this->execute($token)->assertRedirect(route('super-admin.database-reset.index'))->assertSessionHas('success');
        foreach (['pengajuans', 'pengajuan_timelines', 'pengajuan_verifications'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
        foreach (['mahasiswa_profiles', 'mahasiswa_documents', 'periode_bansos', 'jenis_bantuans'] as $table) {
            $this->assertDatabaseCount($table, 1);
        }
        $this->assertDatabaseCount('roles', 3);
        $this->assertDatabaseCount('users', 2);
    }

    public function test_individual_table_can_be_reset_without_deleting_other_data(): void
    {
        $token = $this->preview(['mahasiswa_profiles']);
        $this->execute($token)->assertSessionHas('success');
        $this->assertDatabaseCount('mahasiswa_profiles', 0);
        $this->assertDatabaseCount('mahasiswa_documents', 1);
        $this->assertDatabaseCount('pengajuans', 1);
    }

    public function test_student_account_reset_preserves_staff_multiple_roles_and_master(): void
    {
        $staff = User::factory()->create();
        $staff->assignRole('Operator');
        $mixed = User::factory()->create();
        $mixed->assignRole(['Mahasiswa', 'Super Admin']);
        $token = $this->preview(['student_accounts']);
        $this->execute($token)->assertSessionHas('success');
        $this->assertDatabaseMissing('users', ['id' => $this->student->id]);
        foreach ([$this->admin, $staff, $mixed] as $user) {
            $this->assertDatabaseHas('users', ['id' => $user->id]);
        }
        foreach (['mahasiswa_profiles', 'mahasiswa_documents', 'pengajuans', 'pengajuan_timelines', 'pengajuan_verifications'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
        $this->assertDatabaseCount('roles', 3);
        $this->assertDatabaseCount('periode_bansos', 1);
        $this->assertDatabaseCount('jenis_bantuans', 1);
    }

    public function test_changed_data_requires_a_new_preview(): void
    {
        $token = $this->preview(['mahasiswa_profiles']);
        User::factory()->create()->mahasiswaProfile()->create(['nama_lengkap' => 'Data baru']);
        $this->execute($token)->assertSessionHasErrors('tables');
        $this->assertDatabaseCount('mahasiswa_profiles', 2);
    }

    public function test_failed_reset_rolls_back_all_database_deletions(): void
    {
        $service = app(DatabaseResetService::class);
        $plan = $service->plan(['student_accounts']);
        $studentId = $this->student->id;
        User::deleting(function (User $user) use ($studentId) {
            if ($user->id === $studentId) {
                throw new \RuntimeException('Simulated reset failure');
            }
        });
        try {
            $service->reset(['student_accounts'], $plan);
            $this->fail('Expected reset failure');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Simulated reset failure', $exception->getMessage());
        }
        foreach (['mahasiswa_profiles', 'mahasiswa_documents', 'pengajuans', 'pengajuan_timelines', 'pengajuan_verifications'] as $table) {
            $this->assertDatabaseCount($table, 1);
        }
        $this->assertDatabaseHas('users', ['id' => $studentId]);
    }

    public function test_expired_or_missing_preview_cannot_be_executed(): void
    {
        $this->actingAs($this->admin);
        $this->execute('fake')->assertStatus(419);
        $token = $this->preview(['pengajuans']);
        $this->travel(11)->minutes();
        $this->execute($token)->assertStatus(419);
        $this->assertDatabaseCount('pengajuans', 1);
    }
}
