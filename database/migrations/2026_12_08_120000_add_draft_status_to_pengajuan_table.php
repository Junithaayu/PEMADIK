<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengajuan', function (Blueprint $table) {
            $table->enum('status_pengajuan', [
                'Draft',
                'Diajukan',
                'Terverifikasi',
                'Wawancara',
                'Diterima',
                'Ditolak',
            ])->default('Diajukan')->change();
        });
    }

    public function down(): void
    {
        Schema::table('pengajuan', function (Blueprint $table) {
            $table->enum('status_pengajuan', [
                'Diajukan',
                'Terverifikasi',
                'Wawancara',
                'Diterima',
                'Ditolak',
            ])->default('Diajukan')->change();
        });
    }
};
