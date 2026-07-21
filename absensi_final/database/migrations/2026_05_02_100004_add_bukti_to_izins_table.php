<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
 public function up(): void {
 Schema::table('izins', function (Blueprint $table) {
 $table->string('bukti_path')->nullable()->after('keterangan'); // path file bukti
 $table->string('diajukan_oleh')->default('guru')->after('bukti_path'); // 'guru' atau 'wali'
 $table->enum('status_pengajuan', ['disetujui','menunggu','ditolak'])->default('disetujui')->after('diajukan_oleh');
 });
 }
 public function down(): void {
 Schema::table('izins', function (Blueprint $table) {
 $table->dropColumn(['bukti_path','diajukan_oleh','status_pengajuan']);
 });
 }
};
