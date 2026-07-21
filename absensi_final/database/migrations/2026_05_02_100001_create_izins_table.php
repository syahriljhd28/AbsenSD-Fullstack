<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
 public function up(): void {
 Schema::create('izins', function (Blueprint $table) {
 $table->id();
 $table->foreignId('siswa_id')->constrained('siswas')->onDelete('cascade');
 $table->foreignId('guru_id')->nullable()->constrained('users')->onDelete('set null');
 $table->enum('jenis', ['Izin', 'Sakit']); // Jenis ketidakhadiran
 $table->text('keterangan')->nullable();
 $table->date('tanggal');
 $table->timestamps();
 });
 }
 public function down(): void {
 Schema::dropIfExists('izins');
 }
};
