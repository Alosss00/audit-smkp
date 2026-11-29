<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::dropIfExists('audit_rencana_areas');
        Schema::dropIfExists('audit_rencana_jadwals');
        Schema::dropIfExists('audit_rencana_pengesahans');
        Schema::dropIfExists('audit_rencana_sampels');
        Schema::dropIfExists('audit_rencana_tims');
        Schema::dropIfExists('audit_rencanas');
        Schema::dropIfExists('master_penandatangan_rencana');
        Schema::dropIfExists('audit_ofis');

        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        // Tabel Rencana Audit dan OFI telah dihapus secara permanen atas permintaan pengguna.
    }
};
