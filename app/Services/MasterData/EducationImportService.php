<?php

namespace App\Services\MasterData;

use App\Models\Distrik;
use App\Models\Fakultas;
use App\Models\Kampung;
use App\Models\PerguruanTinggi;
use App\Models\ProgramStudi;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;

class EducationImportService
{
    public const TYPES = [
        'perguruan-tinggi' => ['title' => 'Perguruan Tinggi', 'model' => PerguruanTinggi::class, 'headers' => ['kode', 'nama', 'alamat', 'aktif'], 'example' => ['PT-CONTOH', 'Universitas Contoh', 'Kota Contoh', '1']],
        'fakultas' => ['title' => 'Fakultas', 'model' => Fakultas::class, 'headers' => ['kode', 'nama', 'kode_perguruan_tinggi', 'deskripsi', 'aktif'], 'example' => ['PT-CONTOH-FT', 'Fakultas Teknik', 'PT-CONTOH', '', '1']],
        'program-studi' => ['title' => 'Program Studi', 'model' => ProgramStudi::class, 'headers' => ['kode', 'nama', 'kode_fakultas', 'jenjang', 'deskripsi', 'aktif'], 'example' => ['PT-CONTOH-IF-S1', 'Informatika', 'PT-CONTOH-FT', 'S1', '', '1']],
        'distrik' => ['title' => 'Distrik', 'model' => Distrik::class, 'headers' => ['kode', 'nama', 'deskripsi', 'aktif'], 'example' => ['DST-CONTOH', 'Distrik Contoh', '', '1']],
        'kampung' => ['title' => 'Kampung', 'model' => Kampung::class, 'headers' => ['kode', 'nama', 'kode_distrik', 'deskripsi', 'aktif'], 'example' => ['DST-CONTOH-K01', 'Kampung Contoh', 'DST-CONTOH', '', '1']],
    ];

    public function definition(string $type): array
    {
        abort_unless(isset(self::TYPES[$type]), 404);

        return self::TYPES[$type];
    }

    public function import(string $type, UploadedFile $file, bool $updateExisting): array
    {
        $definition = $this->definition($type);
        $parentDefinition = match ($type) {
            'fakultas' => ['kode_perguruan_tinggi', PerguruanTinggi::class, 'perguruan_tinggi_id'],
            'program-studi' => ['kode_fakultas', Fakultas::class, 'fakultas_id'],
            'kampung' => ['kode_distrik', Distrik::class, 'distrik_id'],
            default => null,
        };
        $rows = $this->readRows($file);
        $header = array_map(fn ($value) => strtolower(trim((string) $value)), array_shift($rows) ?? []);
        while ($header && end($header) === '') {
            array_pop($header);
        }
        if ($header !== $definition['headers']) {
            throw ValidationException::withMessages(['file' => 'Header tidak sesuai. Gunakan template dengan urutan: '.implode(', ', $definition['headers']).'.']);
        }

        $errors = [];
        $prepared = [];
        $seen = [];
        foreach ($rows as $index => $values) {
            $line = $index + 2;
            $values = array_map(fn ($value) => trim((string) ($value ?? '')), $values);
            if (count(array_filter($values, fn ($value) => $value !== '')) === 0) {
                continue;
            }
            if (array_filter(array_slice($values, count($header)), fn ($value) => $value !== '')) {
                $errors[] = "Baris {$line}: terdapat kolom tambahan di luar template.";

                continue;
            }
            $data = array_combine($header, array_pad(array_slice($values, 0, count($header)), count($header), ''));
            $data['aktif'] = $data['aktif'] === '' ? '1' : $data['aktif'];
            $rules = ['kode' => ['required', 'string', 'max:50'], 'nama' => ['required', 'string', 'max:255'], 'aktif' => ['required', Rule::in(['0', '1'])]];
            if ($type === 'perguruan-tinggi') {
                $rules['alamat'] = ['nullable', 'string', 'max:10000'];
            } else {
                $rules['deskripsi'] = ['nullable', 'string', 'max:10000'];
            }
            if ($parentDefinition) {
                $parentKey = $parentDefinition[0];
                $rules[$parentKey] = ['required', 'string', 'max:50'];
            }
            if ($type === 'program-studi') {
                $rules['jenjang'] = ['required', Rule::in(['D1', 'D2', 'D3', 'D4', 'S1', 'S2', 'S3'])];
            }
            $validator = Validator::make($data, $rules, [
                'required' => ':attribute wajib diisi.',
                'max' => ':attribute melebihi batas :max karakter.',
                'in' => ':attribute tidak valid. Periksa panduan template.',
            ]);
            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $message) {
                    $errors[] = "Baris {$line}: {$message}";
                }

                continue;
            }

            $key = mb_strtolower($data['kode']);
            if (isset($seen[$key])) {
                $errors[] = "Baris {$line}: kode {$data['kode']} berulang dalam file (baris {$seen[$key]}).";
            }
            $seen[$key] = $line;
            $model = $definition['model'];
            $existing = $model::where('kode', $data['kode'])->first();
            if ($existing && ! $updateExisting) {
                $errors[] = "Baris {$line}: kode {$data['kode']} sudah terdaftar. Aktifkan pembaruan jika ingin menggantinya.";
            }

            if ($parentDefinition) {
                [$parentKey, $parentModel, $foreignKey] = $parentDefinition;
                $parent = $parentModel::where('kode', $data[$parentKey])->first();
                if (! $parent) {
                    $errors[] = "Baris {$line}: {$parentKey} {$data[$parentKey]} belum terdaftar. Impor data induk lebih dulu.";
                } elseif ($existing && $existing->{$foreignKey} !== $parent->id) {
                    $errors[] = "Baris {$line}: kode {$data['kode']} sudah digunakan pada induk lain. Gunakan kode unik berbeda.";
                } else {
                    $data[$foreignKey] = $parent->id;
                }
                unset($data[$parentKey]);
            }
            $prepared[] = $data;
        }

        if (! $prepared && ! $errors) {
            $errors[] = 'File belum berisi data. Isi mulai baris kedua.';
        }
        if ($errors) {
            $total = count($errors);
            $errors = array_slice($errors, 0, 100);
            if ($total > 100) {
                $errors[] = "Terdapat {$total} kesalahan; hanya 100 pertama ditampilkan.";
            }
            throw ValidationException::withMessages(['file' => $errors]);
        }

        return DB::transaction(function () use ($prepared, $definition, $updateExisting) {
            $result = ['created' => 0, 'updated' => 0];
            $model = $definition['model'];
            foreach ($prepared as $data) {
                $record = $model::where('kode', $data['kode'])->lockForUpdate()->first();
                if ($record && ! $updateExisting) {
                    throw ValidationException::withMessages(['file' => "Kode {$data['kode']} sudah terdaftar. Tidak ada data yang diimpor."]);
                }
                $record ??= new $model;
                $result[$record->exists ? 'updated' : 'created']++;
                $record->fill($data)->save();
            }

            return $result;
        });
    }

    private function readRows(UploadedFile $file): array
    {
        $readerType = match (strtolower($file->getClientOriginalExtension())) {
            'csv' => 'Csv', 'xlsx' => 'Xlsx', 'xls' => 'Xls',
            default => throw ValidationException::withMessages(['file' => 'Gunakan file CSV, XLSX, atau XLS.']),
        };
        $spreadsheet = null;
        try {
            $reader = IOFactory::createReader($readerType);
            $reader->setReadDataOnly(true);
            if ($readerType === 'Csv') {
                $reader->setInputEncoding('guess');
                $reader->setEscapeCharacter('');
            }
            $info = $reader->listWorksheetInfo($file->getRealPath());
            if (count($info) !== 1 || $info[0]['totalRows'] > 5001 || $info[0]['totalColumns'] > 20) {
                throw ValidationException::withMessages(['file' => 'Gunakan satu sheet, maksimal 5.000 baris data dan kolom sesuai template.']);
            }
            $spreadsheet = $reader->load($file->getRealPath());
            $sheet = $spreadsheet->getSheet(0);
            foreach ($sheet->getCellCollection()->getCoordinates() as $coordinate) {
                if ($sheet->getCell($coordinate)->getDataType() === DataType::TYPE_FORMULA) {
                    throw ValidationException::withMessages(['file' => "Sel {$coordinate}: rumus tidak diizinkan. Tempel sebagai nilai/teks."]);
                }
            }

            return $sheet->toArray(null, false, false, false);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            report($exception);
            throw ValidationException::withMessages(['file' => 'File tidak dapat dibaca. Pastikan format file sesuai template dan tidak rusak atau diproteksi.']);
        } finally {
            $spreadsheet?->disconnectWorksheets();
        }
    }
}
