<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        // Insert default Headmaster data
        \DB::table('settings')->insert([
            ['key' => 'nama_kepsek', 'value' => 'H. MUSTOFA, S.Pd.I'],
            ['key' => 'nip_kepsek', 'value' => '196805121991031011'],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
