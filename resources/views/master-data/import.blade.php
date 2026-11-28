<x-app-layout>
    <x-slot name="header">Impor {{ $definition['title'] }}</x-slot>

    <div class="max-w-5xl space-y-5">
        <div>
            <a href="{{ route('master-data.'.$type.'.index') }}" class="text-sm font-medium text-emerald-700">&larr; Kembali ke {{ $definition['title'] }}</a>
            <h1 class="mt-2 text-xl font-semibold text-slate-950">Impor {{ $definition['title'] }}</h1>
            <p class="mt-1 text-sm text-slate-500">Tambahkan banyak data sekaligus menggunakan template CSV atau Excel.</p>
        </div>

        <section class="space-y-4 rounded-lg border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="font-semibold text-slate-950">1. Unduh dan isi template</h2>
            <div class="flex flex-wrap gap-3">
                @foreach (['xlsx' => 'Template Excel (.xlsx)', 'csv' => 'Template CSV (.csv)'] as $format => $label)
                    <a href="{{ route('master-data.education-import.template', ['type' => $type, 'format' => $format]) }}" class="rounded-md border border-emerald-700 px-4 py-2 text-sm font-semibold text-emerald-700 hover:bg-emerald-50">{{ $label }}</a>
                @endforeach
            </div>
            <ul class="list-disc space-y-1 pl-5 text-sm text-slate-600">
                @if (in_array($type, ['distrik', 'kampung']))
                    <li>Urutan impor: <strong>Distrik &rarr; Kampung</strong>. Distrik harus sudah terdaftar sebelum kampung diimpor.</li>
                @else
                    <li>Urutan impor: <strong>Perguruan Tinggi &rarr; Fakultas &rarr; Program Studi</strong>. Data induk harus sudah tersedia.</li>
                @endif
                <li>Pertahankan header pada baris pertama. Isi data mulai baris kedua. Template kosong; contoh di bawah hanya panduan.</li>
                <li>Setiap kode harus unik untuk jenis data tersebut. {{ in_array($type, ['distrik', 'kampung']) ? 'Gunakan awalan kode distrik pada kode kampung agar tidak bentrok.' : 'Gunakan awalan kode kampus pada kode fakultas/prodi agar tidak bentrok.' }}</li>
                <li>Kode penghubung menggunakan kode master data, bukan nomor ID database. Pertahankan format teks agar angka nol di awal tidak hilang.</li>
                <li>Kolom <strong>aktif</strong>: 1 = aktif, 0 = nonaktif. Jika kosong, dianggap aktif.</li>
                @if ($type === 'perguruan-tinggi')
                    <li>Wajib: <strong>kode, nama</strong>. Alamat boleh kosong.</li>
                @elseif ($type === 'fakultas')
                    <li>Wajib: <strong>kode, nama, kode_perguruan_tinggi</strong>. Deskripsi boleh kosong.</li>
                @elseif ($type === 'distrik')
                    <li>Wajib: <strong>kode, nama</strong>. Deskripsi boleh kosong.</li>
                @elseif ($type === 'kampung')
                    <li>Wajib: <strong>kode, nama, kode_distrik</strong>. Deskripsi boleh kosong. Isi kode_distrik sesuai kode pada master data Distrik.</li>
                @else
                    <li>Wajib: <strong>kode, nama, kode_fakultas, jenjang</strong>. Jenjang: D1, D2, D3, D4, S1, S2, S3. Deskripsi boleh kosong.</li>
                @endif
                <li>Format: CSV (pemisah koma atau titik koma), XLSX, XLS. Maksimal 5 MB, satu sheet, dan 5.000 baris data. Gunakan nilai biasa tanpa rumus.</li>
            </ul>
            <div class="overflow-x-auto rounded-md border border-slate-200">
                <table class="min-w-full text-left text-sm">
                    <caption class="p-3 text-left font-medium text-slate-700">Contoh pengisian (bukan data resmi)</caption>
                    <thead class="bg-slate-50"><tr>@foreach ($definition['headers'] as $header)<th class="whitespace-nowrap px-3 py-2 font-semibold text-slate-600">{{ $header }}</th>@endforeach</tr></thead>
                    <tbody><tr>@foreach ($definition['example'] as $value)<td class="whitespace-nowrap px-3 py-2 text-slate-600">{{ $value === '' ? '(boleh kosong)' : $value }}</td>@endforeach</tr></tbody>
                </table>
            </div>
            @if (in_array($type, ['fakultas', 'program-studi', 'kampung']))
                @php($parentType = match ($type) { 'fakultas' => 'perguruan-tinggi', 'program-studi' => 'fakultas', 'kampung' => 'distrik' })
                <a href="{{ route('master-data.'.$parentType.'.index') }}" class="inline-block text-sm font-medium text-emerald-700">Lihat kode {{ str_replace('-', ' ', $parentType) }} yang tersedia &rarr;</a>
            @endif
        </section>

        @if ($errors->any())
            <div role="alert" class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                <p class="font-semibold">Impor gagal. Tidak ada data yang disimpan. Perbaiki file lalu unggah kembali.</p>
                <ul class="mt-2 max-h-80 list-disc space-y-1 overflow-y-auto pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <form method="POST" action="{{ route('master-data.education-import.store', ['type' => $type]) }}" enctype="multipart/form-data" class="space-y-4 rounded-lg border border-slate-200 bg-white p-6 shadow-sm">
            @csrf
            <h2 class="font-semibold text-slate-950">2. Unggah file</h2>
            <div>
                <label for="file" class="block text-sm font-medium text-slate-700">File CSV / Excel</label>
                <input id="file" name="file" type="file" accept=".csv,.xlsx,.xls" required class="mt-2 block w-full rounded-md border border-slate-300 p-2 text-sm text-slate-600">
            </div>
            <label class="flex items-start gap-2 text-sm text-slate-700">
                <input type="checkbox" name="update_existing" value="1" @checked(old('update_existing')) class="mt-0.5 rounded border-slate-300 text-emerald-700 focus:ring-emerald-600">
                <span>Perbarui data dengan kode yang sudah terdaftar. Semua nilai pada baris tersebut akan menggantikan data lama, termasuk kolom kosong. Hubungan induk tidak dapat dipindahkan melalui impor.</span>
            </label>
            <p class="text-sm text-slate-500">Tanpa centang pembaruan, kode yang sudah terdaftar ditolak. Jika ada satu baris bermasalah, seluruh impor dibatalkan.</p>
            <button type="submit" class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Impor Data</button>
        </form>
    </div>
</x-app-layout>
