<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_details', function (Blueprint $table) {
            if (! Schema::hasColumn('audit_details', 'narasumber_wawancara')) {
                $table->text('narasumber_wawancara')->nullable()->after('dokumen_pendukung');
            }
        });
    }

    public function down(): void
    {
        Schema::table('audit_details', function (Blueprint $table) {
            if (Schema::hasColumn('audit_details', 'narasumber_wawancara')) {
                $table->dropColumn('narasumber_wawancara');
            }
        });
    }
};
