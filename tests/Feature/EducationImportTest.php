<?php

namespace Tests\Feature;

use App\Models\Distrik;
use App\Models\Fakultas;
use App\Models\Kampung;
use App\Models\PerguruanTinggi;
use App\Models\User;
use App\Services\MasterData\EducationImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EducationImportTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::firstOrCreate(['name' => 'Super Admin']));

        return $user;
    }

    private function upload(string $type, string $content, array $extra = [])
    {
        return $this->from(route('master-data.education-import.create', $type))
            ->post(route('master-data.education-import.store', $type), [
                'file' => UploadedFile::fake()->createWithContent('data.csv', $content),
                ...$extra,
            ]);
    }

    public function test_import_and_templates_are_only_available_to_super_admin(): void
    {
        $url = route('master-data.education-import.create', 'perguruan-tinggi');
        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->upload('perguruan-tinggi', "kode,nama,alamat,aktif\nA,Kampus A,,1")->assertForbidden();
        $this->get(route('master-data.education-import.template', ['type' => 'fakultas', 'format' => 'xlsx']))->assertForbidden();
        $this->actingAs($this->admin());
        foreach (array_keys(EducationImportService::TYPES) as $type) {
            $this->get(route('master-data.'.$type.'.index'))->assertOk()->assertSee('Impor CSV / Excel');
            $this->get(route('master-data.education-import.create', $type))->assertOk()->assertSee('Unduh dan isi template');
        }
    }

    public function test_csv_import_links_education_hierarchy_and_preserves_leading_zeros(): void
    {
        $this->actingAs($this->admin());
        $this->upload('perguruan-tinggi', "\xEF\xBB\xBFkode,nama,alamat,aktif\r\n001001,Universitas A,Manokwari,1\r\n001002,Universitas B,,0\r\n")
            ->assertSessionHasNoErrors()->assertRedirect(route('master-data.perguruan-tinggi.index'));
        $this->upload('fakultas', "kode;nama;kode_perguruan_tinggi;deskripsi;aktif\n001001-FT;Teknik;001001;;1")
            ->assertSessionHasNoErrors();
        $this->upload('program-studi', "kode,nama,kode_fakultas,jenjang,deskripsi,aktif\n001001-IF,Informatika,001001-FT,D1,,")
            ->assertSessionHasNoErrors()->assertSessionHas('success', 'Impor Program Studi berhasil: 1 data baru, 0 data diperbarui.');

        $campus = PerguruanTinggi::where('kode', '001001')->firstOrFail();
        $faculty = Fakultas::where('kode', '001001-FT')->firstOrFail();
        $this->assertSame($campus->id, $faculty->perguruan_tinggi_id);
        $this->assertDatabaseHas('program_studis', ['kode' => '001001-IF', 'fakultas_id' => $faculty->id, 'jenjang' => 'D1', 'aktif' => true]);
        $this->assertDatabaseHas('perguruan_tinggis', ['kode' => '001002', 'aktif' => false]);
    }

    public function test_invalid_rows_cancel_entire_file_with_row_numbers(): void
    {
        $this->actingAs($this->admin());
        $this->upload('perguruan-tinggi', "kode,nama,alamat,aktif\nA,Kampus A,,1\nB,,,1")
            ->assertSessionHasErrors('file')
            ->assertSessionHas('errors', fn ($bag) => str_contains(implode(' ', $bag->get('file')), 'Baris 3'));
        $this->assertDatabaseCount('perguruan_tinggis', 0);
        $this->upload('fakultas', "kode,nama,kode_perguruan_tinggi,deskripsi,aktif\nFT,Teknik,TIDAK-ADA,,1")
            ->assertSessionHasErrors('file');
        $this->assertDatabaseCount('fakultas', 0);
    }

    public function test_existing_codes_require_explicit_update_and_duplicate_rows_are_rejected(): void
    {
        $this->actingAs($this->admin());
        PerguruanTinggi::create(['kode' => 'A', 'nama' => 'Nama Lama', 'aktif' => true]);
        $csv = "kode,nama,alamat,aktif\nA,Nama Baru,,0";
        $this->upload('perguruan-tinggi', $csv)->assertSessionHasErrors('file');
        $this->assertDatabaseHas('perguruan_tinggis', ['kode' => 'A', 'nama' => 'Nama Lama']);
        $this->upload('perguruan-tinggi', $csv, ['update_existing' => 1])
            ->assertSessionHasNoErrors()->assertSessionHas('success', 'Impor Perguruan Tinggi berhasil: 0 data baru, 1 data diperbarui.');
        $this->assertDatabaseHas('perguruan_tinggis', ['kode' => 'A', 'nama' => 'Nama Baru', 'aktif' => false]);
        $this->upload('perguruan-tinggi', "kode,nama,alamat,aktif\nB,Baru,,1\nB,Duplikat,,1")
            ->assertSessionHasErrors('file');
        $this->assertDatabaseCount('perguruan_tinggis', 1);
    }

    public function test_wrong_headers_empty_files_and_formulas_are_rejected(): void
    {
        $this->actingAs($this->admin());
        foreach (["nama,kode,alamat,aktif\nX,A,,1", 'kode,nama,alamat,aktif', "kode,nama,alamat,aktif\nA,=1+1,,1", "kode,nama,alamat,aktif\nA,Kampus,,2"] as $csv) {
            $this->upload('perguruan-tinggi', $csv)->assertSessionHasErrors('file');
        }
        $this->assertDatabaseCount('perguruan_tinggis', 0);
    }

    public function test_templates_download_with_correct_headers_and_text_columns(): void
    {
        $this->actingAs($this->admin());
        foreach (EducationImportService::TYPES as $type => $definition) {
            foreach (['csv' => 'Csv', 'xlsx' => 'Xlsx'] as $extension => $readerType) {
                $response = $this->get(route('master-data.education-import.template', ['type' => $type, 'format' => $extension]))
                    ->assertOk()->assertDownload("template-{$type}.{$extension}");
                $path = $response->baseResponse->getFile()->getPathname();
                $book = IOFactory::createReader($readerType)->load($path);
                $this->assertSame($definition['headers'], $book->getSheet(0)->toArray()[0]);
                if ($extension === 'xlsx') {
                    $columnStyle = $book->getSheet(0)->getColumnDimension('A')->getXfIndex();
                    $this->assertSame('@', $book->getCellXfByIndex($columnStyle)->getNumberFormat()->getFormatCode());
                    $this->assertSame('A2', $book->getSheet(0)->getFreezePane());
                }
                $book->disconnectWorksheets();
            }
        }
    }

    public function test_excel_files_can_be_imported(): void
    {
        $this->actingAs($this->admin());
        foreach (['xlsx' => 'Xlsx', 'xls' => 'Xls'] as $extension => $writerType) {
            $book = new Spreadsheet;
            $book->getActiveSheet()->fromArray([
                ['kode', 'nama', 'alamat', 'aktif'],
                ['PT-'.$extension, 'Kampus Excel', 'Bintuni', '1'],
            ]);
            $path = tempnam(sys_get_temp_dir(), 'education-import-');
            try {
                IOFactory::createWriter($book, $writerType)->save($path);
                $this->post(route('master-data.education-import.store', 'perguruan-tinggi'), [
                    'file' => UploadedFile::fake()->createWithContent('data.'.$extension, file_get_contents($path)),
                ])->assertSessionHasNoErrors()->assertRedirect(route('master-data.perguruan-tinggi.index'));
                $this->assertDatabaseHas('perguruan_tinggis', ['kode' => 'PT-'.$extension, 'nama' => 'Kampus Excel']);
            } finally {
                @unlink($path);
                $book->disconnectWorksheets();
            }
        }
    }

    public function test_update_cannot_reparent_existing_faculty(): void
    {
        $this->actingAs($this->admin());
        $a = PerguruanTinggi::create(['kode' => 'A', 'nama' => 'Kampus A', 'aktif' => true]);
        PerguruanTinggi::create(['kode' => 'B', 'nama' => 'Kampus B', 'aktif' => true]);
        Fakultas::create(['kode' => 'FT', 'nama' => 'Teknik', 'perguruan_tinggi_id' => $a->id, 'aktif' => true]);
        $this->upload('fakultas', "kode,nama,kode_perguruan_tinggi,deskripsi,aktif\nFT,Teknik,B,,1", ['update_existing' => 1])
            ->assertSessionHasErrors('file');
        $this->assertDatabaseHas('fakultas', ['kode' => 'FT', 'perguruan_tinggi_id' => $a->id]);
    }

    public function test_import_limits_and_corrupt_excel_are_reported_as_validation_errors(): void
    {
        $this->actingAs($this->admin());
        $this->upload('perguruan-tinggi', "kode,nama,alamat,aktif\n".str_repeat("A,Kampus A,,1\n", 5001))
            ->assertSessionHasErrors('file');
        $this->post(route('master-data.education-import.store', 'perguruan-tinggi'), [
            'file' => UploadedFile::fake()->create('data.csv', 5121, 'text/csv'),
        ])->assertSessionHasErrors('file');
        $this->post(route('master-data.education-import.store', 'perguruan-tinggi'), [
            'file' => UploadedFile::fake()->createWithContent('data.xlsx', 'bukan file excel'),
        ])->assertSessionHasErrors('file');
        $this->assertDatabaseCount('perguruan_tinggis', 0);
    }

    public function test_program_import_rejects_invalid_level_without_changing_existing_data(): void
    {
        $this->actingAs($this->admin());
        $campus = PerguruanTinggi::create(['kode' => 'A', 'nama' => 'Kampus A', 'aktif' => true]);
        Fakultas::create(['kode' => 'FT', 'nama' => 'Teknik', 'perguruan_tinggi_id' => $campus->id, 'aktif' => true]);
        $this->upload('program-studi', "kode,nama,kode_fakultas,jenjang,deskripsi,aktif\nIF,Informatika,FT,S1,,1\nXX,Lainnya,FT,S4,,1")
            ->assertSessionHasErrors('file');
        $this->assertDatabaseCount('program_studis', 0);
    }

    public function test_csv_import_creates_districts_and_links_villages_using_district_code(): void
    {
        $this->actingAs($this->admin());
        $this->upload('distrik', "\xEF\xBB\xBFkode,nama,deskripsi,aktif\n001,Distrik Satu,Keterangan,1\n002,Distrik Dua,,0")
            ->assertSessionHasNoErrors()->assertRedirect(route('master-data.distrik.index'))
            ->assertSessionHas('success', 'Impor Distrik berhasil: 2 data baru, 0 data diperbarui.');
        $this->upload('kampung', "kode;nama;kode_distrik;deskripsi;aktif\n001-K01;Kampung Satu;001;;1\n001-K02;Kampung Dua;001;Keterangan;0")
            ->assertSessionHasNoErrors()->assertRedirect(route('master-data.kampung.index'));

        $district = Distrik::where('kode', '001')->firstOrFail();
        $this->assertDatabaseHas('kampungs', ['kode' => '001-K01', 'distrik_id' => $district->id, 'aktif' => true]);
        $this->assertDatabaseHas('kampungs', ['kode' => '001-K02', 'distrik_id' => $district->id, 'aktif' => false]);
        $this->assertDatabaseHas('distriks', ['kode' => '002', 'aktif' => false]);
    }

    public function test_invalid_village_district_cancels_all_rows_and_cannot_move_existing_village(): void
    {
        $this->actingAs($this->admin());
        $a = Distrik::create(['kode' => 'A', 'nama' => 'Distrik A', 'aktif' => true]);
        Distrik::create(['kode' => 'B', 'nama' => 'Distrik B', 'aktif' => true]);
        Kampung::create(['kode' => 'K1', 'nama' => 'Kampung Lama', 'distrik_id' => $a->id, 'aktif' => true]);
        $this->upload('kampung', "kode,nama,kode_distrik,deskripsi,aktif\nK2,Kampung Baru,A,,1\nK3,Kampung Lain,TIDAK-ADA,,1")
            ->assertSessionHasErrors('file')
            ->assertSessionHas('errors', fn ($bag) => str_contains(implode(' ', $bag->get('file')), 'Baris 3'));
        $this->assertDatabaseCount('kampungs', 1);
        $this->upload('kampung', "kode,nama,kode_distrik,deskripsi,aktif\nK1,Kampung Pindah,B,,1", ['update_existing' => 1])
            ->assertSessionHasErrors('file');
        $this->assertDatabaseHas('kampungs', ['kode' => 'K1', 'nama' => 'Kampung Lama', 'distrik_id' => $a->id]);
    }

    public function test_district_and_village_updates_require_explicit_opt_in(): void
    {
        $this->actingAs($this->admin());
        $district = Distrik::create(['kode' => 'A', 'nama' => 'Nama Lama', 'aktif' => true]);
        Kampung::create(['kode' => 'K1', 'nama' => 'Kampung Lama', 'distrik_id' => $district->id, 'aktif' => true]);
        foreach ([
            'distrik' => "kode,nama,deskripsi,aktif\nA,Distrik Baru,,0",
            'kampung' => "kode,nama,kode_distrik,deskripsi,aktif\nK1,Kampung Baru,A,,0",
        ] as $type => $csv) {
            $this->upload($type, $csv)->assertSessionHasErrors('file');
            $this->upload($type, $csv, ['update_existing' => 1])->assertSessionHasNoErrors();
        }
        $this->assertDatabaseHas('distriks', ['kode' => 'A', 'nama' => 'Distrik Baru', 'aktif' => false]);
        $this->assertDatabaseHas('kampungs', ['kode' => 'K1', 'nama' => 'Kampung Baru', 'distrik_id' => $district->id, 'aktif' => false]);
        $this->upload('distrik', "kode,nama,deskripsi,aktif\nB,Distrik Baru,,1\nB,Duplikat,,1")->assertSessionHasErrors('file');
        $this->assertDatabaseCount('distriks', 1);
    }
}
