<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_details', function (Blueprint $table) {
            if (! Schema::hasColumn('audit_details', 'dokumen_pendukung')) {
                $table->string('dokumen_pendukung', 500)->nullable()->after('lampiran');
            }
        });
    }

    public function down(): void
    {
        Schema::table('audit_details', function (Blueprint $table) {
            if (Schema::hasColumn('audit_details', 'dokumen_pendukung')) {
                $table->dropColumn('dokumen_pendukung');
            }
        });
    }
};
