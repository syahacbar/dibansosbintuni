<x-app-layout>
    <x-slot name="header">Profil Mahasiswa</x-slot>
    @php
        $sections = [
            'Kategori Penerima' => ['Jenis Penerima' => $profile->jenis_penerima?->label()],
            'Biodata' => [
                'Nama Lengkap' => $profile->nama_lengkap, 'NIK' => $profile->nik,
                'Tempat Lahir' => $profile->tempat_lahir, 'Tanggal Lahir' => $profile->tanggal_lahir?->format('d-m-Y'),
                'Jenis Kelamin' => match ($profile->jenis_kelamin) { 'L' => 'Laki-laki', 'P' => 'Perempuan', default => null },
                'No. HP' => $profile->no_hp,
            ],
            'Orang Tua' => [
                'Nama Ayah' => $profile->nama_ayah, 'Pekerjaan Ayah' => $profile->pekerjaan_ayah,
                'Nama Ibu' => $profile->nama_ibu, 'Pekerjaan Ibu' => $profile->pekerjaan_ibu,
            ],
            'Pendidikan' => [
                'NIM' => $profile->nim,
                'Perguruan Tinggi' => $profile->perguruan_tinggi_nama ?: $profile->programStudi?->fakultas?->perguruanTinggi?->nama,
                'Fakultas' => $profile->fakultas_nama ?: $profile->programStudi?->fakultas?->nama,
                'Program Studi' => $profile->program_studi_nama ?: $profile->programStudi?->nama,
                'Tanggal Masuk Kuliah' => $profile->tanggal_masuk_kuliah?->format('d-m-Y'),
                'Kota Studi' => $profile->kota_studi,
                'Jenjang Pendidikan' => $profile->jenjang_pendidikan ? $profile->jenjang_pendidikan->label().' ('.$profile->jenjang_pendidikan->value.')' : null,
                'Semester' => $profile->semester, 'IPK' => $profile->ipk,
            ],
            'Rekening' => [
                'Nama Bank' => $profile->nama_bank, 'Nomor Rekening' => $profile->nomor_rekening,
                'Nama Pemilik Rekening' => $profile->nama_pemilik_rekening,
            ],
            'Alamat Domisili Sesuai KTP/KK' => [
                'Distrik' => $profile->distrik?->nama, 'Kampung' => $profile->kampung?->nama,
                'Alamat' => $profile->alamat, 'RT' => $profile->rt, 'RW' => $profile->rw,
            ],
        ];
    @endphp
    <div class="max-w-5xl space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-semibold text-slate-950">Profil Mahasiswa</h1>
                <p class="mt-1 text-sm text-slate-500">Informasi biodata, orang tua, pendidikan, rekening, dan alamat Anda.</p>
            </div>
            <a href="{{ route('mahasiswa.profile.edit', ['edit' => 1]) }}" class="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-700">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m16 3 5 5-12 12-6 1 1-6L16 3Zm-2 2 5 5" /></svg>
                Edit Profil
            </a>
        </div>
        @if (session('success'))
            <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('success') }}</div>
        @endif
        <div class="flex items-center gap-4 rounded-xl border border-slate-200 bg-white p-5">
            <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-xl font-bold text-emerald-700" aria-hidden="true">{{ Str::upper(Str::substr($profile->nama_lengkap ?: auth()->user()->name, 0, 1)) }}</div>
            <div class="min-w-0"><p class="break-words font-semibold text-slate-950">{{ $profile->nama_lengkap ?: auth()->user()->name }}</p><p class="mt-1 break-all text-sm text-slate-500">{{ auth()->user()->email }}</p></div>
        </div>
        @foreach ($sections as $heading => $fields)
            <section class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="profile-section-{{ $loop->iteration }}">
                <h2 id="profile-section-{{ $loop->iteration }}" class="border-b border-slate-100 pb-4 text-base font-semibold text-slate-950">{{ $heading }}</h2>
                <dl class="mt-5 grid gap-x-8 gap-y-5 sm:grid-cols-2">
                    @foreach ($fields as $label => $value)
                        <div class="min-w-0"><dt class="text-sm text-slate-500">{{ $label }}</dt><dd class="mt-1 whitespace-pre-line break-words text-sm font-medium {{ filled($value) ? 'text-slate-900' : 'text-slate-400' }}">{{ filled($value) ? $value : 'Belum diisi' }}</dd></div>
                    @endforeach
                </dl>
            </section>
        @endforeach
    </div>
</x-app-layout>
