<x-app-layout>
    <x-slot name="header">
        Profil Mahasiswa
    </x-slot>

    <div class="max-w-5xl space-y-4">
        <div>
            <h1 class="text-xl font-semibold text-slate-950">Profil Mahasiswa</h1>
            <p class="mt-1 text-sm text-slate-500">Lengkapi biodata, orang tua, pendidikan, rekening, dan alamat.</p>
        </div>

        @if (session('success'))
            <div class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                {{ session('success') }}
            </div>
        @endif

        @php
            $pekerjaanOptions = ['Belum/Tidak Bekerja', 'Petani', 'Nelayan', 'Peternak', 'Pedagang', 'Wiraswasta', 'Pegawai Swasta', 'PNS/ASN', 'TNI', 'Polri', 'Guru/Dosen', 'Buruh', 'Ibu Rumah Tangga', 'Pensiunan'];
            $bankOptions = ['Bank Papua', 'BRI', 'BNI', 'Bank Mandiri', 'BCA', 'BSI', 'Bank Danamon', 'CIMB Niaga', 'BTN'];
            $selectedProdi = $programStudis->firstWhere('id', old('program_studi_id', $profile->program_studi_id));
            $educationOptions = [
                'perguruan_tinggi_nama' => $perguruanTinggis->pluck('nama')->unique(),
                'fakultas_nama' => $fakultasList->pluck('nama')->unique(),
                'program_studi_nama' => $programStudis->pluck('nama')->unique(),
            ];
        @endphp

        <form id="mahasiswa-profile-form" method="POST" action="{{ route('mahasiswa.profile.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <section class="rounded-lg border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-base font-semibold text-slate-950">Kategori Beasiswa & Penerima</h2>
                <div class="mt-4 grid gap-4 md:grid-cols-2">
                    <div x-data="{ jenisBeasiswa: @js(old('jenis_beasiswa', $profile->jenis_beasiswa?->value) ?: 'umum') }">
                        <label for="jenis_beasiswa" class="block text-sm font-medium text-slate-700">Jenis Beasiswa</label>
                        <select id="jenis_beasiswa" name="jenis_beasiswa" x-model="jenisBeasiswa" aria-describedby="jenis_beasiswa_keterangan" class="mt-1 w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-slate-500 focus:ring-slate-500">
                            @foreach ($jenisBeasiswas as $jb)
                                <option value="{{ $jb->value }}" @selected(old('jenis_beasiswa', $profile->jenis_beasiswa?->value) === $jb->value)>
                                    {{ $jb->label() }}
                                </option>
                            @endforeach
                        </select>
                        <div id="jenis_beasiswa_keterangan" class="mt-2 text-sm text-slate-500" aria-live="polite">
                            @foreach ($jenisBeasiswas as $jb)
                                <p x-show="jenisBeasiswa === '{{ $jb->value }}'" @if (old('jenis_beasiswa', $profile->jenis_beasiswa?->value) !== $jb->value) style="display: none" @endif>{{ $jb->description() }}</p>
                            @endforeach
                        </div>
                        @error('jenis_beasiswa')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="jenis_penerima" class="block text-sm font-medium text-slate-700">Jenis Penerima</label>
                        <select id="jenis_penerima" name="jenis_penerima" class="mt-1 w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-slate-500 focus:ring-slate-500">
                            @foreach ($jenisPenerimas as $jp)
                                <option value="{{ $jp->value }}" @selected(old('jenis_penerima', $profile->jenis_penerima?->value) === $jp->value)>
                                    {{ $jp->label() }}
                                </option>
                            @endforeach
                        </select>
                        @error('jenis_penerima')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>
            </section>

            <section class="rounded-lg border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-base font-semibold text-slate-950">Biodata</h2>
                <div class="mt-4 grid gap-4 md:grid-cols-2">
                    <div>
                        <label for="nama_lengkap" class="block text-sm font-medium text-slate-700">Nama Lengkap</label>
                        <input id="nama_lengkap" name="nama_lengkap" value="{{ old('nama_lengkap', $profile->nama_lengkap) }}" class="mt-1 w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-slate-500 focus:ring-slate-500">
                        @error('nama_lengkap')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="nik" class="block text-sm font-medium text-slate-700">NIK</label>
                        <input id="nik" name="nik" value="{{ old('nik', $profile->nik) }}" class="mt-1 w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-slate-500 focus:ring-slate-500">
                        @error('nik')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="tempat_lahir" class="block text-sm font-medium text-slate-700">Tempat Lahir</label>
                        <input id="tempat_lahir" name="tempat_lahir" value="{{ old('tempat_lahir', $profile->tempat_lahir) }}" class="mt-1 w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-slate-500 focus:ring-slate-500">
                        @error('tempat_lahir')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="tanggal_lahir" class="block text-sm font-medium text-slate-700">Tanggal Lahir</label>
                        <x-indonesian-date-input name="tanggal_lahir" :value="old('tanggal_lahir', $profile->tanggal_lahir?->format('d-m-Y'))" :max="now()->subDay()->format('Y-m-d')" />
                        @error('tanggal_lahir')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="jenis_kelamin" class="block text-sm font-medium text-slate-700">Jenis Kelamin</label>
                        <select id="jenis_kelamin" name="jenis_kelamin" class="mt-1 w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-slate-500 focus:ring-slate-500">
                            <option value="">Pilih jenis kelamin</option>
                            <option value="L" @selected(old('jenis_kelamin', $profile->jenis_kelamin) === 'L')>Laki-laki</option>
                            <option value="P" @selected(old('jenis_kelamin', $profile->jenis_kelamin) === 'P')>Perempuan</option>
                        </select>
                        @error('jenis_kelamin')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="no_hp" class="block text-sm font-medium text-slate-700">No. HP</label>
                        <input id="no_hp" name="no_hp" value="{{ old('no_hp', $profile->no_hp) }}" class="mt-1 w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-slate-500 focus:ring-slate-500">
                        @error('no_hp')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>
            </section>

            <section class="rounded-lg border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-base font-semibold text-slate-950">Orang Tua</h2>
                <div class="mt-4 grid gap-4 md:grid-cols-2">
                    @foreach ([
                        'nama_ayah' => 'Nama Ayah',
                        'pekerjaan_ayah' => 'Pekerjaan Ayah',
                        'nama_ibu' => 'Nama Ibu',
                        'pekerjaan_ibu' => 'Pekerjaan Ibu',
                    ] as $name => $label)
                        <div>
                            <label for="{{ $name }}" class="block text-sm font-medium text-slate-700">{{ $label }}</label>
                            @if (str_starts_with($name, 'pekerjaan_'))
                                <x-profile-select :name="$name" :label="$label" :value="old($name, $profile->{$name})" :options="$pekerjaanOptions" />
                            @else
                                <input id="{{ $name }}" name="{{ $name }}" value="{{ old($name, $profile->{$name}) }}" class="mt-1 w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-slate-500 focus:ring-slate-500">
                            @endif
                            @error($name)<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="rounded-lg border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-base font-semibold text-slate-950">Pendidikan</h2>
                <div class="mt-4 grid gap-4 md:grid-cols-2">
                    <div>
                        <label for="tanggal_masuk_kuliah" class="block text-sm font-medium text-slate-700">Tanggal Masuk Kuliah</label>
                        <x-indonesian-date-input name="tanggal_masuk_kuliah" :value="old('tanggal_masuk_kuliah', $profile->tanggal_masuk_kuliah?->format('d-m-Y'))" />
                        @error('tanggal_masuk_kuliah')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="kota_studi" class="block text-sm font-medium text-slate-700">Kota Studi</label>
                        <x-profile-select name="kota_studi" label="Kota Studi" :value="old('kota_studi', $profile->kota_studi)" :groups="$studyCityGroups" />
                        @error('kota_studi')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="jenjang_pendidikan" class="block text-sm font-medium text-slate-700">Jenjang Pendidikan</label>
                        <select id="jenjang_pendidikan" name="jenjang_pendidikan" class="mt-1 w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-slate-500 focus:ring-slate-500">
                            <option value="">Pilih jenjang pendidikan</option>
                            @foreach (\App\Enums\JenjangPendidikan::cases() as $jenjang)
                                <option value="{{ $jenjang->value }}" @selected(old('jenjang_pendidikan', $profile->jenjang_pendidikan?->value) === $jenjang->value)>{{ $jenjang->label() }}</option>
                            @endforeach
                        </select>
                        @error('jenjang_pendidikan')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="nim" class="block text-sm font-medium text-slate-700">NIM</label>
                        <input id="nim" name="nim" value="{{ old('nim', $profile->nim) }}" class="mt-1 w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-slate-500 focus:ring-slate-500">
                        @error('nim')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <input type="hidden" id="program_studi_id" name="program_studi_id" value="{{ old('program_studi_id', $profile->program_studi_id) }}">
                    @foreach ([
                        'perguruan_tinggi_nama' => 'Perguruan Tinggi',
                        'fakultas_nama' => 'Fakultas',
                        'program_studi_nama' => 'Program Studi',
                        'semester' => 'Semester',
                        'ipk' => 'IPK',
                    ] as $name => $label)
                        <div>
                            <label for="{{ $name }}" class="block text-sm font-medium text-slate-700">{{ $label }}</label>
                            @if (isset($educationOptions[$name]))
                                @php
                                    $educationValue = old($name, $profile->{$name} ?: match ($name) {
                                        'perguruan_tinggi_nama' => $selectedProdi?->fakultas?->perguruanTinggi?->nama,
                                        'fakultas_nama' => $selectedProdi?->fakultas?->nama,
                                        default => $selectedProdi?->nama,
                                    });
                                @endphp
                                <x-profile-select :name="$name" :label="$label" :value="$educationValue" :options="$educationOptions[$name]->all()" />
                            @elseif ($name === 'semester')
                                <select id="semester" name="semester" class="mt-1 w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-slate-500 focus:ring-slate-500">
                                    <option value="">Pilih semester</option>
                                    @foreach (range(2, 14) as $semester)
                                        <option value="{{ $semester }}" @selected((string) old('semester', $profile->semester) === (string) $semester)>Semester {{ $semester }}</option>
                                    @endforeach
                                </select>
                            @else
                                <input id="ipk" name="ipk" type="number" min="0" max="4" step="0.01" value="{{ old('ipk', $profile->ipk) }}" class="mt-1 w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-slate-500 focus:ring-slate-500">
                            @endif
                            @error($name)<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="rounded-lg border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-base font-semibold text-slate-950">Rekening</h2>
                <div class="mt-4 grid gap-4 md:grid-cols-3">
                    @foreach ([
                        'nama_bank' => 'Nama Bank',
                        'nomor_rekening' => 'Nomor Rekening',
                        'nama_pemilik_rekening' => 'Nama Pemilik Rekening',
                    ] as $name => $label)
                        <div>
                            <label for="{{ $name }}" class="block text-sm font-medium text-slate-700">{{ $label }}</label>
                            @if ($name === 'nama_bank')
                                <x-profile-select :name="$name" :label="$label" :value="old($name, $profile->{$name})" :options="$bankOptions" />
                            @else
                                <input id="{{ $name }}" name="{{ $name }}" value="{{ old($name, $profile->{$name}) }}" class="mt-1 w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-slate-500 focus:ring-slate-500">
                            @endif
                            @error($name)<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="rounded-lg border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-base font-semibold text-slate-950">Alamat Domisilli Sesuai KTP/KK</h2>
                <div class="mt-4 grid gap-4 md:grid-cols-2">
                    <div>
                        <label for="distrik_id" class="block text-sm font-medium text-slate-700">Distrik</label>
                        <select id="distrik_id" name="distrik_id" class="mt-1 w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-slate-500 focus:ring-slate-500">
                            <option value="">Pilih distrik</option>
                            @foreach ($distriks as $distrik)
                                <option value="{{ $distrik->id }}" @selected((string) old('distrik_id', $profile->distrik_id) === (string) $distrik->id)>{{ $distrik->nama }}</option>
                            @endforeach
                        </select>
                        @error('distrik_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="kampung_id" class="block text-sm font-medium text-slate-700">Kampung</label>
                        <select id="kampung_id" name="kampung_id" class="mt-1 w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-slate-500 focus:ring-slate-500">
                            <option value="">Pilih kampung</option>
                            @foreach ($kampungs as $kampung)
                                <option data-distrik="{{ $kampung->distrik_id }}" value="{{ $kampung->id }}" @selected((string) old('kampung_id', $profile->kampung_id) === (string) $kampung->id)>{{ $kampung->nama }} - {{ $kampung->distrik?->nama }}</option>
                            @endforeach
                        </select>
                        @error('kampung_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="md:col-span-2">
                        <label for="alamat" class="block text-sm font-medium text-slate-700">Alamat Lengkap</label>
                        <textarea id="alamat" name="alamat" rows="4" class="mt-1 w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-slate-500 focus:ring-slate-500">{{ old('alamat', $profile->alamat) }}</textarea>
                        @error('alamat')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="rt" class="block text-sm font-medium text-slate-700">RT</label>
                        <input id="rt" name="rt" value="{{ old('rt', $profile->rt) }}" class="mt-1 w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-slate-500 focus:ring-slate-500">
                        @error('rt')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="rw" class="block text-sm font-medium text-slate-700">RW</label>
                        <input id="rw" name="rw" value="{{ old('rw', $profile->rw) }}" class="mt-1 w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-slate-500 focus:ring-slate-500">
                        @error('rw')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>
            </section>

            <div class="flex justify-end">
                <button type="submit" class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">
                    Simpan Profil
                </button>
            </div>
        </form>
    </div>
    <script>
        (() => {
            const form = document.getElementById('mahasiswa-profile-form');
            const campus = form.querySelector('#perguruan_tinggi_nama');
            const faculty = form.querySelector('#fakultas_nama');
            const study = form.querySelector('#program_studi_nama');
            const studyId = form.querySelector('#program_studi_id');
            const district = form.querySelector('#distrik_id');
            const village = form.querySelector('#kampung_id');
            const faculties = {{ Illuminate\Support\Js::from($fakultasList->map(fn ($item) => ['name' => $item->nama, 'campus' => $item->perguruanTinggi?->nama])) }};
            const studies = {{ Illuminate\Support\Js::from($programStudis->map(fn ($item) => ['id' => $item->id, 'name' => $item->nama, 'faculty' => $item->fakultas?->nama, 'campus' => $item->fakultas?->perguruanTinggi?->nama])) }};
            const root = select => select.closest('[data-profile-select]');
            const isCustom = select => root(select).dataset.custom === '1';
            const valueOf = select => isCustom(select) ? root(select).querySelector('input').value : select.value;
            const reset = (select, manual = false) => {
                root(select).dataset.custom = manual ? '1' : '0';
                root(select).dispatchEvent(new CustomEvent('reset-profile-choice', { detail: { manual } }));
                select.value = manual ? '__other' : '';
                root(select).querySelector('input').value = '';
            };
            const rebuild = (select, names, placeholder, preserve = false) => {
                const previous = select.value;
                const values = [...new Set(names.filter(Boolean))];
                if (preserve && previous && previous !== '__other' && !values.includes(previous)) values.push(previous);
                select.replaceChildren(new Option(placeholder, ''), ...values.map(name => new Option(name, name)), new Option('Lainnya (isi sendiri)', '__other'));
                select.value = values.includes(previous) ? previous : (isCustom(select) ? '__other' : '');
            };
            const updateStudies = (preserve = false) => {
                rebuild(study, studies.filter(item => item.campus === valueOf(campus) && item.faculty === valueOf(faculty)).map(item => item.name), 'Pilih program studi', preserve);
            };
            const syncId = () => {
                studyId.value = [campus, faculty, study].some(isCustom) ? '' : (studies.find(item => item.campus === valueOf(campus) && item.faculty === valueOf(faculty) && item.name === valueOf(study))?.id ?? '');
            };
            root(campus).addEventListener('profile-choice-changed', () => {
                reset(faculty, isCustom(campus));
                reset(study, isCustom(campus));
                rebuild(faculty, faculties.filter(item => item.campus === valueOf(campus)).map(item => item.name), 'Pilih fakultas');
                updateStudies();
                syncId();
            });
            root(faculty).addEventListener('profile-choice-changed', () => {
                reset(study, isCustom(campus) || isCustom(faculty));
                updateStudies();
                syncId();
            });
            root(study).addEventListener('profile-choice-changed', syncId);
            const filterVillages = (reset = false) => {
                if (reset) village.value = '';
                for (const option of village.options) {
                    if (!option.value) continue;
                    const available = option.dataset.distrik === district.value;
                    option.hidden = !available;
                    option.disabled = !available;
                }
                if (village.selectedOptions[0]?.disabled) village.value = '';
            };
            district.addEventListener('change', () => filterVillages(true));
            rebuild(faculty, faculties.filter(item => item.campus === valueOf(campus)).map(item => item.name), 'Pilih fakultas', true);
            updateStudies(true);
            syncId();
            filterVillages();
        })();
    </script>
</x-app-layout>
