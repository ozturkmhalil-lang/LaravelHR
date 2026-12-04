<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // ── Liste tablosu ──
        Schema::create('checklist_lists', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name', 150);
            $table->string('code', 50)->unique();
            $table->text('description')->nullable();
            $table->string('icon', 50)->default('ti ti-list-check');
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        // ── Mevcut 3 listeyi taşı ──
        DB::table('checklist_lists')->insert([
            ['name' => 'İşe Giriş Evrakları',  'code' => 'onboarding_docs',  'icon' => 'ti ti-file-text', 'sort_order' => 1, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'İşe Giriş İşlemleri', 'code' => 'onboarding_tasks', 'icon' => 'ti ti-login',     'sort_order' => 2, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'İşten Çıkış İşlemleri','code' => 'offboarding',     'icon' => 'ti ti-logout',    'sort_order' => 3, 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()],
        ]);

        // ── checklist_items'a FK ekle ──
        Schema::table('checklist_items', function (Blueprint $table) {
            $table->unsignedBigInteger('checklist_list_id')->nullable()->after('type');
            $table->index('checklist_list_id');
        });

        // ── Mevcut kayıtları yeni listeye bağla ──
        foreach (['onboarding_docs', 'onboarding_tasks', 'offboarding'] as $code) {
            $listId = DB::table('checklist_lists')->where('code', $code)->value('id');

            if ($listId) {
                DB::table('checklist_items')
                    ->where('type', $code)
                    ->update(['checklist_list_id' => $listId]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('checklist_items', function (Blueprint $table) {
            $table->dropIndex(['checklist_list_id']);
            $table->dropColumn('checklist_list_id');
        });

        Schema::dropIfExists('checklist_lists');
    }
};
