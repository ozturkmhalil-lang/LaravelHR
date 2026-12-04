<?php

use App\Services\LeaveAccrualService;
use Carbon\Carbon;

it('1-5 yıl arası 14 gün verir', function () {
    $type = makeLeaveType();
    $type->seniorityRules()->createMany([
        ['min_year' => 1, 'max_year' => 5,  'days' => 14],
        ['min_year' => 6, 'max_year' => 15, 'days' => 20],
        ['min_year' => 16, 'max_year' => null, 'days' => 26],
    ]);

    $emp = makeEmployee(['hired_on' => now()->subYears(3)]);

    expect(LeaveAccrualService::entitlementFor($emp, $type, now()))->toBe(14.0);
});

it('6 yıl kıdemde 20 gün verir', function () {
    $type = makeLeaveType();
    $type->seniorityRules()->createMany([
        ['min_year' => 1, 'max_year' => 5,  'days' => 14],
        ['min_year' => 6, 'max_year' => 15, 'days' => 20],
    ]);

    $emp = makeEmployee(['hired_on' => now()->subYears(6)]);

    expect(LeaveAccrualService::entitlementFor($emp, $type, now()))->toBe(20.0);
});

it('kıdem kuralı yoksa default_days kullanır', function () {
    $type = makeLeaveType(['default_days' => 3]);
    $emp  = makeEmployee(['hired_on' => now()->subYears(2)]);

    expect(LeaveAccrualService::entitlementFor($emp, $type, now()))->toBe(3.0);
});

it('yaş istisnası 18 altına 20 gün verir', function () {
    $type = makeLeaveType(['age_rule_enabled' => 1]);
    $type->seniorityRules()->create([
        'min_year' => 1, 'max_year' => null, 'days' => 14,
    ]);

    $emp = makeEmployee([
        'hired_on'   => now()->subYears(2),
        'birth_date' => now()->subYears(17),
    ]);

    expect(LeaveAccrualService::entitlementFor($emp, $type, now()))->toBe(20.0);
});
