<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shifts', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name', 100);
            $table->string('code', 50)->unique();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();

            // Çalışma günleri
            $table->boolean('mon')->default(true);
            $table->boolean('tue')->default(true);
            $table->boolean('wed')->default(true);
            $table->boolean('thu')->default(true);
            $table->boolean('fri')->default(true);
            $table->boolean('sat')->default(false);
            $table->boolean('sun')->default(false);

            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Varsayılan vardiyalar
        DB::table('shifts')->insert([
            [
                'name' => 'Standart (Pzt-Cum)', 'code' => 'STANDARD',
                'start_time' => '09:00:00', 'end_time' => '18:00:00',
                'mon' => 1, 'tue' => 1, 'wed' => 1, 'thu' => 1, 'fri' => 1, 'sat' => 0, 'sun' => 0,
                'is_active' => 1, 'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'name' => 'Cumartesi Dahil (Pzt-Cmt)', 'code' => 'SATURDAY',
                'start_time' => '09:00:00', 'end_time' => '18:00:00',
                'mon' => 1, 'tue' => 1, 'wed' => 1, 'thu' => 1, 'fri' => 1, 'sat' => 1, 'sun' => 0,
                'is_active' => 1, 'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'name' => '7/24 Vardiya', 'code' => 'ALL_DAYS',
                'start_time' => null, 'end_time' => null,
                'mon' => 1, 'tue' => 1, 'wed' => 1, 'thu' => 1, 'fri' => 1, 'sat' => 1, 'sun' => 1,
                'is_active' => 1, 'created_at' => now(), 'updated_at' => now(),
            ],
        ]);

        // employees.shift_id yoksa ekle
        if (!Schema::hasColumn('employees', 'shift_id')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->unsignedBigInteger('shift_id')->nullable()->after('collar_id');
                $table->index('shift_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('employees', 'shift_id')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->dropIndex(['shift_id']);
                $table->dropColumn('shift_id');
            });
        }

        Schema::dropIfExists('shifts');
    }
};
