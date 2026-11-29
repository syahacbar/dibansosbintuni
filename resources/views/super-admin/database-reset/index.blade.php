<x-app-layout>
    <x-slot name="header">Reset Database</x-slot>
    <div class="max-w-3xl space-y-4">
        <h1 class="text-xl font-semibold text-slate-950">Reset Database</h1>
        <p class="text-sm text-slate-600">Pilih data yang ingin dikosongkan. Data master, pengaturan, role, permission, dan akun petugas tetap tersimpan.</p>
        @if (session('success'))<div role="status" class="rounded-md bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('success') }}</div>@endif
        @if ($errors->any())<div role="alert" class="rounded-md bg-red-50 p-4 text-sm text-red-700">{{ $errors->first() }}</div>@endif
        <form method="POST" action="{{ route('super-admin.database-reset.preview') }}" class="space-y-5 rounded-lg border border-slate-200 bg-white p-6">
            @csrf
            <fieldset class="space-y-3">
                <legend class="mb-3 font-semibold text-slate-900">Data yang akan dihapus</legend>
                @foreach ($options as $key => $label)
                    <label class="flex items-center gap-3 text-sm text-slate-700"><input type="checkbox" name="tables[]" value="{{ $key }}" @checked(in_array($key, old('tables', []))) class="rounded border-slate-300">{{ $label }}</label>
                @endforeach
            </fieldset>
            <div class="rounded-md bg-amber-50 p-4 text-sm text-amber-900 space-y-2">
                <p>Menghapus pengajuan juga menghapus riwayat tahapan dan hasil verifikasinya.</p>
                <p>Memilih akun mahasiswa ikut mengosongkan seluruh biodata, berkas, pengajuan, serta riwayat verifikasi. Hanya akun dengan role Mahasiswa saja yang dihapus; akun petugas dan akun dengan beberapa role tetap tersimpan.</p>
                <p>Reset menghapus isi database. File unggahan fisik dan format PDF Pakta Integritas tetap tersimpan.</p>
            </div>
            <button class="rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Tinjau Data yang Akan Dihapus</button>
        </form>
    </div>
</x-app-layout>
