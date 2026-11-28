<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('mahasiswa_profiles')->where('jenis_beasiswa', 'kedinasan')->update(['jenis_beasiswa' => 'murni']);
    }

    public function down(): void
    {
        DB::table('mahasiswa_profiles')->where('jenis_beasiswa', 'murni')->update(['jenis_beasiswa' => 'kedinasan']);
    }
};
