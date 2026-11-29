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
                if (! Schema::hasColumn('audit_laporans', 'gambaran_umum_items')) {
                    $table->json('gambaran_umum_items')->nullable()->after('penutup_tim_snapshot');
                }
                if (! Schema::hasColumn('audit_laporans', 'lingkup_items')) {
                    $table->json('lingkup_items')->nullable()->after('gambaran_umum_items');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('audit_laporans')) {
            Schema::table('audit_laporans', function (Blueprint $table) {
                $cols = [];
                foreach (['gambaran_umum_items', 'lingkup_items'] as $col) {
                    if (Schema::hasColumn('audit_laporans', $col)) {
                        $cols[] = $col;
                    }
                }
                if (! empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
