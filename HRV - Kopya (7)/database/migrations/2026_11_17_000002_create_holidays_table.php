<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateHolidaysTable extends Migration
{
    public function up(): void
    {
        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->comment('Tatil adı, örn: 29 Ekim Cumhuriyet Bayramı');
            $table->date('date')->comment('Tatil tarihi');
            $table->enum('type', ['national', 'religious', 'company'])->default('national')
                ->comment('national: resmi tatil, religious: dini bayram, company: şirket tatili');
            $table->boolean('is_recurring')->default(false)
                ->comment('Her yıl tekrarlı mı? (örn: 1 Ocak gibi sabit tarih)');
            $table->integer('year')->nullable()->comment('Tekrarlı değilse hangi yıl (dini bayramlar gibi)');
            $table->text('description')->nullable()->comment('Açıklama');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['date', 'is_active']);
            $table->index('year');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('holidays');
    }
};
