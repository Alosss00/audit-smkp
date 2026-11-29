<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('perusahaans') && ! Schema::hasColumn('perusahaans', 'logo_path')) {
            Schema::table('perusahaans', function (Blueprint $table) {
                $table->string('logo_path', 255)->nullable()->after('nama_jobsite');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('perusahaans') && Schema::hasColumn('perusahaans', 'logo_path')) {
            Schema::table('perusahaans', function (Blueprint $table) {
                $table->dropColumn('logo_path');
            });
        }
    }
};
