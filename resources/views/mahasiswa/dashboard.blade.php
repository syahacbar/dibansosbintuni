<x-app-layout>
    <x-slot name="header">Dashboard Mahasiswa</x-slot>

    @php
        $submitted = $latestPengajuan && ($latestPengajuan->submitted_at || $latestPengajuan->status !== \App\Enums\PengajuanStatus::Draft);
        $steps = [
            ['title' => 'Lengkapi biodata', 'done' => empty($readiness['profile_missing']), 'description' => empty($readiness['profile_missing']) ? 'Biodata persyaratan pengajuan sudah lengkap.' : 'Belum diisi: '.implode(', ', $readiness['profile_missing']).'.', 'url' => route('mahasiswa.profile.edit'), 'action' => 'Lengkapi Biodata', 'review' => 'Lihat Biodata'],
            ['title' => 'Unggah berkas', 'done' => empty($readiness['documents_missing']), 'description' => empty($readiness['documents_missing']) ? 'Semua berkas wajib sudah diunggah.' : 'Belum diunggah: '.implode(', ', $readiness['documents_missing']).'.', 'url' => route('mahasiswa.documents.index'), 'action' => 'Unggah Berkas', 'review' => 'Lihat Berkas'],
            ['title' => 'Ajukan beasiswa', 'done' => (bool) $submitted, 'description' => $submitted ? 'Pengajuan beasiswa sudah dikirim.' : ($latestPengajuan ? 'Pengajuan masih berupa draft dan belum dikirim.' : 'Belum ada pengajuan bantuan. Ajukan beasiswa setelah biodata serta berkas lengkap.'), 'url' => $latestPengajuan ? route('mahasiswa.pengajuan.show', $latestPengajuan) : route('mahasiswa.pengajuan.index'), 'action' => $latestPengajuan ? 'Lanjutkan Pengajuan' : 'Ajukan Beasiswa', 'review' => 'Lihat Pengajuan'],
        ];
        $completed = collect($steps)->where('done', true)->count();
        $nextStep = collect($steps)->firstWhere('done', false);
        $percentage = (int) round($completed / 3 * 100);
        $icons = [
            'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8m8-3 2 2 3-3M17 15h5m-5 4h5',
            'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8m-6-6v6h6M8 13h8m-8 4h5',
            'm22 2-7 20-4-9-9-4L22 2ZM22 2 11 13',
        ];
        $statusColor = match ($latestPengajuan?->status) {
            \App\Enums\PengajuanStatus::Revisi => 'bg-amber-50 text-amber-800 border-amber-200',
            \App\Enums\PengajuanStatus::Ditolak => 'bg-red-50 text-red-700 border-red-200',
            \App\Enums\PengajuanStatus::Disetujui, \App\Enums\PengajuanStatus::Disalurkan => 'bg-emerald-50 text-emerald-800 border-emerald-200',
            default => 'bg-blue-50 text-blue-800 border-blue-200',
        };
    @endphp

    <div class="w-full space-y-6 pb-4">
        <section class="relative overflow-hidden rounded-3xl bg-slate-950 text-white" aria-labelledby="welcome-heading">
            <div class="absolute inset-y-0 right-0 w-1/2 bg-gradient-to-l from-emerald-900/60 to-transparent" aria-hidden="true"></div>
            <div class="relative grid items-center gap-8 p-6 sm:p-8 xl:grid-cols-5 xl:p-10">
                <div class="xl:col-span-3">
                    <p class="text-xs font-semibold uppercase tracking-widest text-emerald-300">Beasiswa Pendidikan ? Teluk Bintuni</p>
                    <h1 id="welcome-heading" class="mt-4 break-words text-3xl font-bold tracking-tight sm:text-4xl">Halo, {{ auth()->user()->name }}!</h1>
                    <p class="mt-4 max-w-xl text-sm leading-7 text-slate-300 sm:text-base">Langkah kecil hari ini, peluang besar untuk masa depan. Lengkapi persyaratan dan ajukan beasiswa Anda di sini.</p>
                    <a href="{{ $nextStep ? $nextStep['url'] : route('mahasiswa.pengajuan.show', $latestPengajuan) }}" class="mt-6 inline-flex items-center gap-3 rounded-xl bg-emerald-400 px-5 py-3 text-sm font-bold text-slate-950 transition hover:bg-emerald-300 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-emerald-300">
                        {{ $nextStep ? $nextStep['action'] : 'Lihat Pengajuan' }}
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6" /></svg>
                    </a>
                </div>
                <div class="relative hidden justify-center xl:col-span-2 xl:flex" aria-hidden="true">
                    <svg viewBox="0 0 360 240" class="w-full max-w-sm" fill="none">
                        <circle cx="185" cy="122" r="106" fill="#064e3b"/><circle cx="185" cy="122" r="85" stroke="#34d399" stroke-opacity=".25" stroke-dasharray="5 9"/>
                        <rect x="92" y="60" width="170" height="143" rx="16" fill="#022c22" transform="rotate(-8 92 60)"/>
                        <rect x="101" y="54" width="170" height="143" rx="16" fill="#ecfdf5"/>
                        <path d="m137 86 49-21 49 21-49 21-49-21Z" fill="#059669"/><path d="M156 100v20c17 12 43 12 60 0v-20" fill="#10b981"/><path d="M235 87v29" stroke="#fbbf24" stroke-width="4" stroke-linecap="round"/>
                        <rect x="126" y="145" width="91" height="7" rx="3.5" fill="#a7f3d0"/><rect x="126" y="161" width="63" height="7" rx="3.5" fill="#d1fae5"/>
                        <circle cx="264" cy="166" r="30" fill="#34d399"/><path d="m250 166 9 9 19-20" stroke="#064e3b" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="m73 88 4-10 4 10 10 4-10 4-4 10-4-10-10-4 10-4Z" fill="#fcd34d"/><circle cx="279" cy="64" r="5" fill="#6ee7b7"/><circle cx="81" cy="169" r="4" fill="#6ee7b7"/>
                    </svg>
                </div>
            </div>
        </section>

        <section aria-labelledby="progress-heading" class="space-y-5">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-widest text-emerald-700">Persiapan beasiswa</p>
                    <h2 id="progress-heading" class="mt-1 text-xl font-bold text-slate-950">Progres Tahapan Mahasiswa</h2>
                </div>
                <span class="rounded-full border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700">{{ $completed }} dari 3 tahap selesai</span>
            </div>
            <div class="h-2 overflow-hidden rounded-full bg-slate-200" role="progressbar" aria-label="Kelengkapan tahapan mahasiswa" aria-valuemin="0" aria-valuemax="3" aria-valuenow="{{ $completed }}" aria-valuetext="{{ $completed }} dari 3 tahap selesai">
                <div class="h-full rounded-full bg-emerald-500" style="width: {{ $percentage }}%"></div>
            </div>
            <ol class="grid gap-5 md:grid-cols-3" aria-label="Checklist persyaratan mahasiswa">
                @foreach ($steps as $step)
                    <li class="relative flex flex-col overflow-hidden rounded-2xl border bg-white p-5 shadow-sm sm:p-6 {{ $step['done'] ? 'border-emerald-200' : 'border-slate-200' }}" data-step="{{ $loop->iteration }}" data-complete="{{ $step['done'] ? 'true' : 'false' }}">
                        <div class="flex items-start justify-between gap-3">
                            <span class="flex h-14 w-14 items-center justify-center rounded-2xl {{ $loop->first ? 'bg-blue-50 text-blue-600' : ($loop->iteration === 2 ? 'bg-violet-50 text-violet-600' : 'bg-emerald-50 text-emerald-600') }}">
                                <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons[$loop->index] }}" /></svg>
                            </span>
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1.5 text-xs font-semibold {{ $step['done'] ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $step['done'] ? 'm5 12 4 4L19 6' : 'm6 6 12 12M18 6 6 18' }}" /></svg>
                                {{ $step['done'] ? 'Sudah selesai' : 'Belum selesai' }}
                            </span>
                        </div>
                        <p class="mt-6 text-xs font-semibold uppercase tracking-widest text-slate-400">Tahap 0{{ $loop->iteration }}</p>
                        <h3 class="mt-2 text-lg font-bold text-slate-950">{{ $step['title'] }}</h3>
                        <p class="mb-6 mt-3 text-sm leading-6 text-slate-500">{{ $step['description'] }}</p>
                        <a href="{{ $step['url'] }}" class="mt-auto inline-flex items-center justify-between gap-3 rounded-xl border px-4 py-3 text-sm font-semibold transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 {{ $step['done'] ? 'border-slate-200 text-slate-700 hover:bg-slate-50' : 'border-slate-900 bg-slate-900 text-white hover:bg-slate-700' }}">
                            {{ $step['done'] ? $step['review'] : $step['action'] }}
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6" /></svg>
                        </a>
                    </li>
                @endforeach
            </ol>
        </section>

        <div class="grid gap-5 lg:grid-cols-5">
            <section class="rounded-2xl border border-slate-200 bg-white p-6 lg:col-span-3" aria-labelledby="next-heading">
                <div class="flex items-start gap-4">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600"><svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 18h6m-5 3h4M8 14a6 6 0 1 1 8 0c-1 .8-1 2-1 2H9s0-1.2-1-2Z" /></svg></span>
                    <div class="min-w-0">
                        <h2 id="next-heading" class="font-bold text-slate-950">{{ $nextStep ? 'Selanjutnya untuk Anda' : 'Semua tahapan sudah selesai' }}</h2>
                        <p class="mt-2 text-sm leading-6 text-slate-500">{{ $nextStep ? 'Mulai dari tahap yang belum selesai: '.$nextStep['title'].'. Pastikan data sesuai dengan dokumen asli sebelum mengirim pengajuan.' : 'Pengajuan Anda sudah terkirim. Pantau hasil pemeriksaan dan catatan operator melalui detail pengajuan.' }}</p>
                        @if ($latestPengajuan?->isRevisi())
                            <p class="mt-3 text-sm font-medium leading-6 text-amber-800">Perbaiki data atau berkas sesuai catatan operator, lalu kirim ulang pengajuan melalui halaman detail.</p>
                        @endif
                    </div>
                </div>
            </section>
            <section class="rounded-2xl border border-slate-200 bg-white p-6 lg:col-span-2" aria-labelledby="status-heading">
                <h2 id="status-heading" class="font-bold text-slate-950">Status Pengajuan Terbaru</h2>
                @if ($latestPengajuan)
                    <div class="mt-3 flex flex-wrap items-center gap-3"><span class="rounded-full border px-3 py-1 text-xs font-semibold {{ $statusColor }}">{{ $latestPengajuan->status->label() }}</span><span class="break-all text-xs text-slate-500">{{ $latestPengajuan->nomor_pengajuan }}</span></div>
                    <p class="mt-3 text-sm text-slate-500">{{ $latestPengajuan->jenisBantuan?->nama }}</p>
                    @if ($latestPengajuan->verification_notes)
                        <p class="mt-3 whitespace-pre-line break-words text-sm leading-6 text-slate-600">Catatan operator: {{ $latestPengajuan->verification_notes }}</p>
                    @endif
                    <a href="{{ route('mahasiswa.pengajuan.show', $latestPengajuan) }}" class="mt-4 inline-flex text-sm font-semibold text-emerald-700 underline underline-offset-4 hover:text-emerald-900">Lihat detail pengajuan</a>
                @else
                    <p class="mt-3 text-sm leading-6 text-slate-500">Belum ada pengajuan bantuan. Selesaikan biodata dan unggah berkas untuk memulai perjalanan beasiswa Anda.</p>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
