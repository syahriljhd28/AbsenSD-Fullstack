<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
 public function up(): void {
 // Only add if not exists (safe migration)
 if (!Schema::hasColumn('users', 'fcm_token')) {
 Schema::table('users', function (Blueprint $table) {
 $table->string('fcm_token')->nullable()->after('remember_token');
 });
 }
 }
 public function down(): void {
 if (Schema::hasColumn('users', 'fcm_token')) {
 Schema::table('users', function (Blueprint $table) {
 $table->dropColumn('fcm_token');
 });
 }
 }
};
