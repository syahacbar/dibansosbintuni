<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mahasiswa_profiles', function (Blueprint $table) {
            $table->date('tanggal_masuk_kuliah')->nullable();
            $table->string('kota_studi')->nullable();
            $table->string('jenjang_pendidikan', 10)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('mahasiswa_profiles', function (Blueprint $table) {
            $table->dropColumn(['tanggal_masuk_kuliah', 'kota_studi', 'jenjang_pendidikan']);
        });
    }
};
