<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['7 Suku Bintuni' => '7 Suku', 'Orang Asli Papua (OAP)' => 'OAP'] as $label => $value) {
            DB::table('mahasiswa_profiles')->where('jenis_penerima', $label)->update(['jenis_penerima' => $value]);
        }
    }

    public function down(): void
    {
        // Keep canonical values so existing profiles remain readable.
    }
};
