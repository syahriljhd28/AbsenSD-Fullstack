<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
 /**
 * Run the migrations.
 */
 public function up(): void
{
 Schema::create('siswas', function (Blueprint $table) {
 $table->id();
 $table->string('nis')->unique(); // ID unik untuk scan QR
 $table->string('nama');
 $table->integer('kelas'); // Angka 1-6
 // Status untuk mendukung fitur Lulus/Pindah/Tinggal Kelas sesuai manual
 $table->enum('status', ['Aktif', 'Lulus', 'Pindah', 'Tinggal'])->default('Aktif');
 $table->string('qr_path')->nullable(); 
 $table->timestamps();
 });
}

 /**
 * Reverse the migrations.
 */
 public function down(): void
 {
 Schema::dropIfExists('siswas');
 }
};
