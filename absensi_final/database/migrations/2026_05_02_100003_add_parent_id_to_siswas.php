<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
 public function up(): void {
 if (!Schema::hasColumn('siswas', 'parent_id')) {
 Schema::table('siswas', function (Blueprint $table) {
 $table->foreignId('parent_id')->nullable()->constrained('users')->onDelete('set null')->after('status');
 });
 }
 }
 public function down(): void {
 if (Schema::hasColumn('siswas', 'parent_id')) {
 Schema::table('siswas', function (Blueprint $table) {
 $table->dropForeign(['parent_id']);
 $table->dropColumn('parent_id');
 });
 }
 }
};
