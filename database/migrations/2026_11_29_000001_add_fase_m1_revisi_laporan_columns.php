<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('perusahaans', function (Blueprint $table) {
            $table->string('nama_jobsite', 150)->nullable()->after('kode_perusahaan');
        });

        Schema::table('audit_laporans', function (Blueprint $table) {
            $table->date('periode_diaudit_mulai')->nullable()->after('tanggal_laporan');
            $table->date('periode_diaudit_selesai')->nullable()->after('periode_diaudit_mulai');
            $table->string('tempat_penutup', 100)->nullable()->after('tempat_penerbitan');
            $table->date('tanggal_penutup')->nullable()->after('tempat_penutup');
            $table->json('penutup_tim_snapshot')->nullable()->after('tanggal_penutup');
        });
    }

    public function down(): void
    {
        Schema::table('audit_laporans', function (Blueprint $table) {
            $table->dropColumn([
                'periode_diaudit_mulai',
                'periode_diaudit_selesai',
                'tempat_penutup',
                'tanggal_penutup',
                'penutup_tim_snapshot',
            ]);
        });

        Schema::table('perusahaans', function (Blueprint $table) {
            $table->dropColumn('nama_jobsite');
        });
    }
};
