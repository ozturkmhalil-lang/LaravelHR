<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_settings', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('key', 100)->unique();
            $table->string('value', 255)->nullable();
            $table->string('description', 255)->nullable();
            $table->timestamps();
        });

        DB::table('leave_settings')->insert([
            [
                'key'         => 'max_advance_days',
                'value'       => '10',
                'description' => 'Maksimum avans (eksi) izin günü',
                'created_at'  => now(),
                'updated_at'  => now(),
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_settings');
    }
};
