<?php

namespace Tests\Feature;

use App\Models\MahasiswaProfile;
use App\Models\Distrik;
use App\Models\Kampung;
use App\Models\PerguruanTinggi;
use App\Models\Fakultas;
use App\Models\ProgramStudi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MahasiswaProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_can_be_accessed(): void
    {
        $user = User::factory()->create(['name' => 'Mahasiswa Demo']);

        $this->actingAs($user)
            ->get(route('mahasiswa.profile.edit'))
            ->assertOk()
            ->assertSee('Profil Mahasiswa')
            ->assertSee('Jenis Penerima')
            ->assertSee('Edit Profil')
            ->assertSee('Belum diisi')
            ->assertDontSee('id="mahasiswa-profile-form"', false)
            ->assertDontSee('Jenis Beasiswa')
            ->assertDontSee('name="jenis_beasiswa"', false);

        $this->assertDatabaseHas('mahasiswa_profiles', [
            'user_id' => $user->id,
            'nama_lengkap' => 'Mahasiswa Demo',
        ]);
    }

    public function test_profile_displays_saved_values_and_returns_to_read_view_after_saving(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('mahasiswa.profile.edit', ['edit' => 1]))
            ->assertOk()->assertSee('id="mahasiswa-profile-form"', false)->assertSee('Batal');
        $this->put(route('mahasiswa.profile.update'), ['nama_lengkap' => 'Nama Baru', 'nik' => '9100000000000099', 'ipk' => '0.00'])
            ->assertSessionHasNoErrors()->assertRedirect(route('mahasiswa.profile.edit'));
        $this->get(route('mahasiswa.profile.edit'))->assertOk()->assertSee('Nama Baru')->assertSee('9100000000000099')
            ->assertSee('0.00')->assertSee('Profil mahasiswa berhasil diperbarui.')
            ->assertDontSee('id="mahasiswa-profile-form"', false)->assertDontSee('Jenis Beasiswa');
    }

    public function test_failed_validation_keeps_form_open_and_preserves_input(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->from(route('mahasiswa.profile.edit'))->put(route('mahasiswa.profile.update'), ['nama_lengkap' => '', 'nim' => 'NIM-BELUM-TERSIMPAN'])
            ->assertSessionHasErrors('nama_lengkap');
        $this->get(route('mahasiswa.profile.edit'))->assertOk()->assertSee('id="mahasiswa-profile-form"', false)
            ->assertSee('NIM-BELUM-TERSIMPAN');
    }

    public function test_recipient_codes_remain_compatible_with_existing_data_and_new_labels(): void
    {
        $user = User::factory()->create();
        $profile = $user->mahasiswaProfile()->create(['nama_lengkap' => $user->name, 'jenis_penerima' => 'OAP']);
        foreach (['OAP' => 'Orang Asli Papua (OAP)', '7 Suku' => '7 Suku Bintuni'] as $value => $label) {
            \Illuminate\Support\Facades\DB::table('mahasiswa_profiles')->where('id', $profile->id)->update(['jenis_penerima' => $value]);
            $this->assertSame($value, $profile->fresh()->jenis_penerima->value);
            $this->actingAs($user)->get(route('mahasiswa.profile.edit'))->assertOk()->assertSee($label);
            $this->get(route('mahasiswa.profile.edit', ['edit' => 1]))->assertOk()
                ->assertSee('value="'.$value.'" selected', false);
        }
    }

    public function test_profile_can_be_updated(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('mahasiswa.profile.update'), [
                'jenis_beasiswa' => 'murni',
                'jenis_penerima' => 'Nusantara',
                'nik' => '9100000000000001',
                'nim' => 'MHS001',
                'nama_lengkap' => 'Mahasiswa Teluk Bintuni',
                'tempat_lahir' => 'Bintuni',
                'tanggal_lahir' => '01-01-2002',
                'jenis_kelamin' => 'L',
                'no_hp' => '081234567890',
                'nama_ayah' => 'Ayah Demo',
                'nama_ibu' => 'Ibu Demo',
                'semester' => '4',
                'ipk' => '3.50',
                'nama_bank' => 'Bank Papua',
                'nomor_rekening' => '1234567890',
                'nama_pemilik_rekening' => 'Mahasiswa Teluk Bintuni',
                'alamat' => 'Teluk Bintuni',
            ])
            ->assertRedirect(route('mahasiswa.profile.edit'));

        $this->assertDatabaseHas('mahasiswa_profiles', [
            'user_id' => $user->id,
            'jenis_beasiswa' => 'murni',
            'jenis_penerima' => 'Nusantara',
            'nik' => '9100000000000001',
            'nim' => 'MHS001',
            'nama_lengkap' => 'Mahasiswa Teluk Bintuni',
        ]);

        $this->assertInstanceOf(MahasiswaProfile::class, $user->fresh()->mahasiswaProfile);
    }

    public function test_education_choices_render_and_selected_program_saves_matching_names(): void
    {
        $user = User::factory()->create();
        $campus = PerguruanTinggi::create(['kode' => 'UP', 'nama' => 'Universitas Papua', 'aktif' => true]);
        $faculty = Fakultas::create(['kode' => 'FT', 'nama' => 'Fakultas Teknik', 'perguruan_tinggi_id' => $campus->id, 'aktif' => true]);
        $study = ProgramStudi::create(['kode' => 'IF', 'nama' => 'Informatika', 'fakultas_id' => $faculty->id, 'jenjang' => 'S1', 'aktif' => true]);

        $this->actingAs($user)->get(route('mahasiswa.profile.edit', ['edit' => 1]))
            ->assertOk()->assertSee('Universitas Papua')->assertSee('Fakultas Teknik')
            ->assertSee('Informatika')->assertSee('Lainnya (isi sendiri)')->assertSee('Semester 14');

        $this->put(route('mahasiswa.profile.update'), [
            'nama_lengkap' => $user->name,
            'program_studi_id' => $study->id,
            'perguruan_tinggi_nama' => 'Nama tidak sesuai',
            'nama_bank' => 'Bank Pilihan Sendiri',
            'pekerjaan_ayah' => 'Pengrajin',
        ])->assertSessionHasNoErrors()->assertRedirect(route('mahasiswa.profile.edit'));

        $this->assertDatabaseHas('mahasiswa_profiles', [
            'user_id' => $user->id,
            'program_studi_id' => $study->id,
            'perguruan_tinggi_nama' => $campus->nama,
            'fakultas_nama' => $faculty->nama,
            'program_studi_nama' => $study->nama,
            'nama_bank' => 'Bank Pilihan Sendiri',
            'pekerjaan_ayah' => 'Pengrajin',
        ]);

        $this->get(route('mahasiswa.profile.edit', ['edit' => 1]))->assertOk()->assertSee('Bank Pilihan Sendiri')->assertSee('Pengrajin');
    }

    public function test_village_must_belong_to_selected_district(): void
    {
        $user = User::factory()->create();
        $district = Distrik::create(['kode' => 'A', 'nama' => 'Distrik A', 'aktif' => true]);
        $other = Distrik::create(['kode' => 'B', 'nama' => 'Distrik B', 'aktif' => true]);
        $village = Kampung::create(['kode' => 'KA', 'nama' => 'Kampung A', 'distrik_id' => $district->id, 'aktif' => true]);
        $data = ['nama_lengkap' => $user->name, 'distrik_id' => $other->id, 'kampung_id' => $village->id];

        $this->actingAs($user)->put(route('mahasiswa.profile.update'), $data)->assertSessionHasErrors('kampung_id');
        $data['distrik_id'] = $district->id;
        $this->put(route('mahasiswa.profile.update'), $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('mahasiswa_profiles', ['user_id' => $user->id, 'distrik_id' => $district->id, 'kampung_id' => $village->id]);
    }

    public function test_education_details_can_be_saved_and_displayed_for_all_levels(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        foreach (\App\Enums\JenjangPendidikan::cases() as $level) {
            $this->put(route('mahasiswa.profile.update'), [
                'nama_lengkap' => $user->name,
                'tanggal_masuk_kuliah' => '19-08-2024',
                'kota_studi' => 'Manokwari',
                'jenjang_pendidikan' => $level->value,
            ])->assertSessionHasNoErrors()->assertRedirect(route('mahasiswa.profile.edit'));

            $profile = $user->fresh()->mahasiswaProfile;
            $this->assertSame('2024-08-19', $profile->tanggal_masuk_kuliah->format('Y-m-d'));
            $this->assertSame('Manokwari', $profile->kota_studi);
            $this->assertSame($level, $profile->jenjang_pendidikan);

            $this->get(route('mahasiswa.profile.edit', ['edit' => 1]))->assertOk()
                ->assertSee('value="19-08-2024"', false)
                ->assertSee('value="Manokwari"', false)
                ->assertSee('value="'.$level->value.'" selected', false);
        }
    }

    public function test_invalid_education_details_are_rejected(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->put(route('mahasiswa.profile.update'), [
            'nama_lengkap' => $user->name,
            'tanggal_masuk_kuliah' => 'bukan-tanggal',
            'kota_studi' => str_repeat('a', 256),
            'jenjang_pendidikan' => 'S4',
        ])->assertSessionHasErrors(['tanggal_masuk_kuliah', 'kota_studi', 'jenjang_pendidikan']);
    }

    public function test_previous_scholarship_value_is_migrated_and_no_longer_accepted(): void
    {
        $user = User::factory()->create();
        \Illuminate\Support\Facades\DB::table('mahasiswa_profiles')->insert([
            'user_id' => $user->id,
            'nama_lengkap' => $user->name,
            'jenis_beasiswa' => 'kedinasan',
        ]);

        $migration = require database_path('migrations/2026_11_29_000001_replace_kedinasan_with_murni_in_mahasiswa_profiles.php');
        $migration->up();

        $this->assertSame(\App\Enums\JenisBeasiswa::Murni, $user->fresh()->mahasiswaProfile->jenis_beasiswa);
        $this->actingAs($user)->get(route('mahasiswa.profile.edit', ['edit' => 1]))->assertOk();
        $this->put(route('mahasiswa.profile.update'), [
            'nama_lengkap' => $user->name,
            'jenis_beasiswa' => 'kedinasan',
        ])->assertSessionHasErrors('jenis_beasiswa');
    }

    public function test_indonesian_dates_are_stored_and_redisplayed_without_swapping_day_and_month(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->put(route('mahasiswa.profile.update'), [
            'nama_lengkap' => $user->name,
            'tanggal_lahir' => '05-08-2002',
            'tanggal_masuk_kuliah' => '29-02-2024',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(MahasiswaProfile::where('user_id', $user->id)
            ->whereDate('tanggal_lahir', '2002-08-05')
            ->whereDate('tanggal_masuk_kuliah', '2024-02-29')->exists());
        $this->get(route('mahasiswa.profile.edit', ['edit' => 1]))->assertOk()
            ->assertSee('value="05-08-2002"', false)
            ->assertSee('value="29-02-2024"', false);

        $this->put(route('mahasiswa.profile.update'), [
            'nama_lengkap' => $user->name,
            'tanggal_lahir' => '',
            'tanggal_masuk_kuliah' => '',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('mahasiswa_profiles', [
            'user_id' => $user->id, 'tanggal_lahir' => null, 'tanggal_masuk_kuliah' => null,
        ]);
    }

    public function test_invalid_dates_and_non_indonesian_formats_are_rejected(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        foreach (['31-04-2024', '29-02-2023', '2024-08-19', '19/08/2024'] as $date) {
            $this->from(route('mahasiswa.profile.edit'))->put(route('mahasiswa.profile.update'), [
                'nama_lengkap' => $user->name,
                'tanggal_lahir' => $date,
                'tanggal_masuk_kuliah' => $date,
            ])->assertSessionHasErrors(['tanggal_lahir', 'tanggal_masuk_kuliah'])
                ->assertSessionHasInput('tanggal_lahir', $date)
                ->assertSessionHasInput('tanggal_masuk_kuliah', $date);
        }
    }

    public function test_study_city_dropdown_contains_regencies_from_all_provinces(): void
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user)->get(route('mahasiswa.profile.edit', ['edit' => 1]))->assertOk();
        $document = new \DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());
        $xpath = new \DOMXPath($document);
        $this->assertSame(38, $xpath->query('//select[@id="kota_studi"]/optgroup')->length);
        $this->assertSame(514, $xpath->query('//select[@id="kota_studi"]/optgroup/option')->length);
        $response->assertSee('Kabupaten Teluk Bintuni')->assertSee('Kota Surabaya')
            ->assertSee('Papua Barat Daya')->assertSee('Lainnya (isi sendiri)');
    }

    public function test_custom_city_and_education_names_replace_previous_program_and_are_preserved(): void
    {
        $user = User::factory()->create();
        $campus = PerguruanTinggi::create(['kode' => 'UP', 'nama' => 'Universitas Papua', 'aktif' => true]);
        $faculty = Fakultas::create(['kode' => 'FT', 'nama' => 'Teknik', 'perguruan_tinggi_id' => $campus->id, 'aktif' => true]);
        $study = ProgramStudi::create(['kode' => 'IF', 'nama' => 'Informatika', 'fakultas_id' => $faculty->id, 'jenjang' => 'S1', 'aktif' => true]);
        MahasiswaProfile::create(['user_id' => $user->id, 'nama_lengkap' => $user->name, 'program_studi_id' => $study->id]);

        $values = [
            'nama_lengkap' => $user->name,
            'kota_studi' => 'Kota Studi Luar Negeri',
            'perguruan_tinggi_nama' => 'Kampus Pilihan Sendiri',
            'fakultas_nama' => 'Fakultas Pilihan Sendiri',
            'program_studi_nama' => 'Prodi Pilihan Sendiri',
            'program_studi_id' => '',
        ];
        $this->actingAs($user)->put(route('mahasiswa.profile.update'), $values)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('mahasiswa_profiles', [...$values, 'user_id' => $user->id, 'program_studi_id' => null]);
        $response = $this->get(route('mahasiswa.profile.edit', ['edit' => 1]))->assertOk();
        foreach (['Kota Studi Luar Negeri', 'Kampus Pilihan Sendiri', 'Fakultas Pilihan Sendiri', 'Prodi Pilihan Sendiri'] as $name) {
            $response->assertSee('value="'.$name.'" selected', false);
        }
        $this->assertDatabaseCount('perguruan_tinggis', 1);
    }
}
