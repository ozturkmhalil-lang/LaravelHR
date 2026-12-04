<?php

use App\Models\Holiday;
use App\Services\WorkingDayService;
use Carbon\Carbon;

it('Pzt-Cum vardiyada 5 iş günü sayar', function () {
    $emp = makeEmployee(['shift_id' => makeShift()->id]);

    $days = WorkingDayService::countWorkingDays(
        $emp,
        Carbon::parse('2026-12-21'),   // Pazartesi
        Carbon::parse('2026-12-25')    // Cuma
    );

    expect($days)->toBe(5.0);
});

it('Cumartesi dahil vardiyada 6 iş günü sayar', function () {
    $emp = makeEmployee(['shift_id' => makeShift(['sat' => 1])->id]);

    $days = WorkingDayService::countWorkingDays(
        $emp,
        Carbon::parse('2026-12-21'),
        Carbon::parse('2026-12-26')
    );

    expect($days)->toBe(6.0);
});

it('hafta sonu 0 gün sayar', function () {
    $emp = makeEmployee(['shift_id' => makeShift()->id]);

    $days = WorkingDayService::countWorkingDays(
        $emp,
        Carbon::parse('2026-12-26'),   // Cumartesi
        Carbon::parse('2026-12-27')    // Pazar
    );

    expect($days)->toBe(0.0);
});

it('resmi tatili düşer', function () {
    $emp = makeEmployee(['shift_id' => makeShift()->id]);

    Holiday::create([
        'date'      => '2026-12-24',
        'name'      => 'Test Tatil',
        'is_active' => 1,
    ]);

    $days = WorkingDayService::countWorkingDays(
        $emp,
        Carbon::parse('2026-12-21'),
        Carbon::parse('2026-12-25')
    );

    expect($days)->toBe(4.0);
});
