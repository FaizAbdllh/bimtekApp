<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bimteks', function (Blueprint $table) {
            $table->boolean('has_materi')->default(true)->after('butuh_verifikasi_dokumen');
        });
    }

    public function down(): void
    {
        Schema::table('bimteks', function (Blueprint $table) {
            $table->dropColumn('has_materi');
        });
    }
};
