<x-app-layout>
    <x-slot name="header">Konfirmasi Reset Database</x-slot>
    <div class="max-w-3xl space-y-4">
        <h1 class="text-xl font-semibold text-slate-950">Tinjau Reset Data</h1>
        <p class="text-sm text-red-700">Data berikut akan dihapus permanen, termasuk data terkait yang tercantum. Tindakan ini tidak dapat dibatalkan.</p>
        <div class="rounded-lg border border-slate-200 bg-white p-5">
            <table class="w-full text-left text-sm"><thead><tr><th class="pb-3">Data</th><th class="pb-3 text-right">Jumlah</th></tr></thead><tbody>
                @foreach ($plan as $row)<tr class="border-t border-slate-100"><td class="py-3">{{ $row['label'] }}</td><td class="py-3 text-right">{{ $row['count'] }}</td></tr>@endforeach
            </tbody></table>
        </div>
        <p class="text-sm text-slate-600">Data master, pengaturan, akun petugas, file fisik unggahan, dan format Pakta Integritas tetap tersimpan.</p>
        @if ($errors->any())<div role="alert" class="rounded-md bg-red-50 p-4 text-sm text-red-700">{{ $errors->first() }}</div>@endif
        <form method="POST" action="{{ route('super-admin.database-reset.destroy') }}" class="space-y-4 rounded-lg border border-red-200 bg-white p-5">
            @csrf @method('DELETE')
            <input type="hidden" name="token" value="{{ $token }}">
            <div><label for="confirmation" class="block text-sm font-medium text-slate-700">Ketik RESET DATA untuk mengonfirmasi</label><input id="confirmation" name="confirmation" required autocomplete="off" class="mt-1 w-full rounded-md border-slate-300"></div>
            <div><label for="password" class="block text-sm font-medium text-slate-700">Password Super Admin</label><input id="password" name="password" type="password" required autocomplete="current-password" class="mt-1 w-full rounded-md border-slate-300"></div>
            <div class="flex flex-wrap gap-3"><a href="{{ route('super-admin.database-reset.index') }}" class="rounded-md border border-slate-300 px-4 py-2 text-sm">Batal / Ubah Pilihan</a><button class="rounded-md bg-red-700 px-4 py-2 text-sm font-semibold text-white hover:bg-red-800">Hapus Data yang Ditinjau</button></div>
        </form>
    </div>
</x-app-layout>
