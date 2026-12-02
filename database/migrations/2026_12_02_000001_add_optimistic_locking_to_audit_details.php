<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_details', function (Blueprint $table) {
            if (! Schema::hasColumn('audit_details', 'version')) {
                $table->unsignedInteger('version')->default(1)->after('lampiran');
            }
            if (! Schema::hasColumn('audit_details', 'updated_by')) {
                $table->foreignId('updated_by')
                    ->nullable()
                    ->after('version')
                    ->constrained('users')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('audit_details', function (Blueprint $table) {
            if (Schema::hasColumn('audit_details', 'updated_by')) {
                $table->dropConstrainedForeignId('updated_by');
            }
            if (Schema::hasColumn('audit_details', 'version')) {
                $table->dropColumn('version');
            }
        });
    }
};
