<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fotos', function (Blueprint $table) {
            // Halaman-halaman dari satu PDF berbagi kelompok yang sama dan tampil sebagai satu berkas.
            $table->uuid('kelompok')->nullable()->index();
            $table->string('nama_asli', 150)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('fotos', function (Blueprint $table) {
            $table->dropIndex(['kelompok']);
            $table->dropColumn(['kelompok', 'nama_asli']);
        });
    }
};
