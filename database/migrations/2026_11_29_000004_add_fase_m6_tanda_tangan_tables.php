<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (! Schema::hasColumn('users', 'tanda_tangan_path')) {
                    $table->string('tanda_tangan_path', 255)->nullable()->after('is_active');
                }
                if (! Schema::hasColumn('users', 'tanda_tangan_updated_at')) {
                    $table->timestamp('tanda_tangan_updated_at')->nullable()->after('tanda_tangan_path');
                }
            });
        }

        if (! Schema::hasTable('audit_laporan_tanda_tangans')) {
            Schema::create('audit_laporan_tanda_tangans', function (Blueprint $table) {
                $table->id();
                $table->foreignId('audit_laporan_id')->constrained('audit_laporans')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('jabatan', 60);
                $table->string('nama_penandatangan', 150);
                $table->string('tanda_tangan_path', 255);
                $table->string('content_hash_sha256', 64);
                $table->string('ip_address', 45)->nullable();
                $table->string('user_agent', 255)->nullable();
                $table->timestamp('signed_at');
                $table->timestamp('revoked_at')->nullable();
                $table->softDeletes();
                $table->timestamps();

                $table->index(['audit_laporan_id', 'user_id', 'revoked_at'], 'idx_laporan_ttd_active');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_laporan_tanda_tangans');

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                $cols = [];
                foreach (['tanda_tangan_path', 'tanda_tangan_updated_at'] as $col) {
                    if (Schema::hasColumn('users', $col)) {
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
