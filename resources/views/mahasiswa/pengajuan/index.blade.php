<x-app-layout>
    <x-slot name="header">Pengajuan Bantuan</x-slot>
    <div class="max-w-3xl space-y-4">
        <div>
            <h1 class="text-xl font-semibold text-slate-950">Pengajuan Beasiswa</h1>
            <p class="mt-1 text-sm text-slate-500">Setiap mahasiswa hanya dapat mengajukan satu beasiswa.</p>
        </div>
        @if (session('error'))
            <div role="alert" class="rounded-md border border-red-200 bg-red-50 p-4 text-sm text-red-700">{{ session('error') }}</div>
        @endif
        <section class="rounded-lg border border-slate-200 bg-white p-6 shadow-sm">
            @if ($pengajuans->isEmpty())
                <h2 class="font-semibold text-slate-900">Ajukan beasiswa Anda</h2>
                <p class="mt-2 text-sm text-slate-600">Pastikan biodata dan semua berkas wajib sudah lengkap sebelum mengajukan beasiswa.</p>
                @if ($missingPrerequisites)
                    <ul class="mt-4 list-disc space-y-1 pl-5 text-sm text-red-700">
                        @foreach ($missingPrerequisites as $missing)<li>{{ $missing }}</li>@endforeach
                    </ul>
                    <div class="mt-4 flex flex-wrap gap-4 text-sm font-medium text-slate-700">
                        <a class="underline" href="{{ route('mahasiswa.profile.edit') }}">Lengkapi Biodata</a>
                        <a class="underline" href="{{ route('mahasiswa.documents.index') }}">Unggah Berkas</a>
                    </div>
                @endif
                <form method="POST" action="{{ route('mahasiswa.pengajuan.store') }}" class="mt-5">
                    @csrf
                    <button type="submit" @disabled(count($missingPrerequisites) > 0) class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700 disabled:cursor-not-allowed disabled:opacity-50">Ajukan Beasiswa</button>
                </form>
            @else
                @foreach ($pengajuans as $pengajuan)
                    <div class="space-y-3 border-b border-slate-100 py-3 last:border-0">
                        <div class="flex flex-wrap justify-between gap-2">
                            <h2 class="font-semibold text-slate-900">{{ $pengajuan->nomor_pengajuan }}</h2>
                            <span class="text-sm font-semibold text-slate-700">{{ $pengajuan->status->label() }}</span>
                        </div>
                        <p class="text-sm text-slate-500">Anda sudah memiliki pengajuan beasiswa. Pantau status atau perbaiki berkas melalui detail pengajuan.</p>
                        <a href="{{ route('mahasiswa.pengajuan.show', $pengajuan) }}" class="inline-flex rounded-md border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Lihat Pengajuan</a>
                    </div>
                @endforeach
            @endif
        </section>
    </div>
</x-app-layout>
