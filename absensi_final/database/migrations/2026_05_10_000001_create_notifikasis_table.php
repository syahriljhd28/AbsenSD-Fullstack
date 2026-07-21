<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
 public function up(): void
 {
 Schema::create('notifikasis', function (Blueprint $table) {
 $table->id();
 $table->foreignId('user_id')->constrained()->onDelete('cascade'); // penerima (wali)
 $table->string('judul');
 $table->text('pesan');
 $table->string('tipe')->default('info'); // hadir, izin, konfirmasi
 $table->boolean('dibaca')->default(false);
 $table->timestamps();
 });
 }

 public function down(): void
 {
 Schema::dropIfExists('notifikasis');
 }
};
