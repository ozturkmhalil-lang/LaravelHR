<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddManagementFieldsToLeaveTypesTable extends Migration
{
    public function up(): void
    {
        Schema::table('leave_types', function (Blueprint $table) {
            // 1. gün_tipi: İzin günü nasıl hesaplanacak
            //    business_day = İş günü (hafta sonu ve resmi tatiller hariç)
            //    calendar_day = Takvim günü (tüm günler dahil)
            $table->enum('day_type', ['business_day', 'calendar_day'])->default('business_day')->after('unit');

            // 2. yillik_izinde_kullanilir: Yıllık izin raporlamasında bu tür sayılacak mı
            $table->boolean('used_in_annual_leave')->default(false)->after('day_type');

            // 3. modul: Bu izin türü hangi modülde kullanılacak
            //    leave      = İzinler modülü
            //    attendance = Devamsızlık modülü (ileride kullanılacak)
            $table->enum('module', ['leave', 'attendance'])->default('leave')->after('used_in_annual_leave');

            // Index
            $table->index('module');
        });
    }

    public function down(): void
    {
        Schema::table('leave_types', function (Blueprint $table) {
            $table->dropIndex(['module']);
            $table->dropColumn(['day_type', 'used_in_annual_leave', 'module']);
        });
    }
};
