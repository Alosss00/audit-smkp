<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('audit_laporans')) {
            Schema::table('audit_laporans', function (Blueprint $table) {
                if (! Schema::hasColumn('audit_laporans', 'lampiran_checklist')) {
                    $table->json('lampiran_checklist')->nullable()->after('lingkup_items');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('audit_laporans')) {
            Schema::table('audit_laporans', function (Blueprint $table) {
                if (Schema::hasColumn('audit_laporans', 'lampiran_checklist')) {
                    $table->dropColumn('lampiran_checklist');
                }
            });
        }
    }
};
