<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shifts', function (Blueprint $table) {
            // Yemek molası
            $table->time('lunch_start')->nullable()->after('end_time');
            $table->time('lunch_end')->nullable()->after('lunch_start');
            $table->unsignedSmallInteger('lunch_minutes')->default(0)->after('lunch_end');

            // Ara mola
            $table->time('break_start')->nullable()->after('lunch_minutes');
            $table->time('break_end')->nullable()->after('break_start');
            $table->unsignedSmallInteger('break_minutes')->default(0)->after('break_end');

            // Çalışma süresi
            $table->decimal('daily_hours', 4, 2)->default(0)->after('break_minutes');
            $table->decimal('weekly_hours', 5, 2)->default(0)->after('daily_hours');

            // Esneklik / gece
            $table->boolean('is_night_shift')->default(false)->after('weekly_hours');
            $table->boolean('is_flexible')->default(false)->after('is_night_shift');
            $table->unsignedSmallInteger('flex_tolerance_minutes')->default(0)->after('is_flexible');

            // Açıklama
            $table->text('description')->nullable()->after('flex_tolerance_minutes');
        });
    }

    public function down(): void
    {
        Schema::table('shifts', function (Blueprint $table) {
            $table->dropColumn([
                'lunch_start', 'lunch_end', 'lunch_minutes',
                'break_start', 'break_end', 'break_minutes',
                'daily_hours', 'weekly_hours',
                'is_night_shift', 'is_flexible', 'flex_tolerance_minutes',
                'description',
            ]);
        });
    }
};
