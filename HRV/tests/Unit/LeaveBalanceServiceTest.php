<?php

use App\Models\LeaveBalance;
use App\Services\LeaveBalanceService;

it('bakiye yeterliyse geçer', function () {
    $type = makeLeaveType(['used_in_annual_leave' => 1]);
    $emp  = makeEmployee();

    LeaveBalance::create([
        'employee_id'      => $emp->id,
        'leave_type_id'    => $type->leave_type_id,
        'year'             => 2026,
        'entitlement_days' => 10,
        'used_balance'     => 0,
    ]);

    $result = LeaveBalanceService::check(
        $type->leave_type_id, $emp->id, '2026-12-21', 5
    );

    expect($result['ok'])->toBeTrue()
        ->and($result['requires_approval'])->toBeFalse();
});

it('bakiye yoksa engeller', function () {
    $type = makeLeaveType(['used_in_annual_leave' => 1]);
    $emp  = makeEmployee();

    $result = LeaveBalanceService::check(
        $type->leave_type_id, $emp->id, '2026-12-21', 5
    );

    expect($result['ok'])->toBeFalse()
        ->and($result['message'])->toContain('tanımlı değil');
});

it('tür eksi bakiyeye izin vermiyorsa engeller', function () {
    $type = makeLeaveType([
        'used_in_annual_leave' => 1,
        'negative_days'        => null,
        'negative_unlimited'   => 0,
    ]);
    $emp = makeEmployee();

    LeaveBalance::create([
        'employee_id'      => $emp->id,
        'leave_type_id'    => $type->leave_type_id,
        'year'             => 2026,
        'entitlement_days' => 5,
        'used_balance'     => 0,
    ]);

    $result = LeaveBalanceService::check(
        $type->leave_type_id, $emp->id, '2026-12-21', 10
    );

    expect($result['ok'])->toBeFalse()
        ->and($result['message'])->toContain('eksi bakiye kullanılamaz');
});

it('kişiye avans verilmemişse engeller', function () {
    $type = makeLeaveType([
        'used_in_annual_leave' => 1,
        'negative_days'        => 5,
    ]);
    $emp = makeEmployee();

    LeaveBalance::create([
        'employee_id'      => $emp->id,
        'leave_type_id'    => $type->leave_type_id,
        'year'             => 2026,
        'entitlement_days' => 5,
        'used_balance'     => 0,
        'allow_advance'    => 0,
    ]);

    $result = LeaveBalanceService::check(
        $type->leave_type_id, $emp->id, '2026-12-21', 8
    );

    expect($result['ok'])->toBeFalse()
        ->and($result['message'])->toContain('avans izin tanımlı değil');
});

it('avans açıksa ve limit içindeyse onay ister', function () {
    $type = makeLeaveType([
        'used_in_annual_leave' => 1,
        'negative_days'        => 5,
    ]);
    $emp = makeEmployee();

    LeaveBalance::create([
        'employee_id'      => $emp->id,
        'leave_type_id'    => $type->leave_type_id,
        'year'             => 2026,
        'entitlement_days' => 5,
        'used_balance'     => 0,
        'allow_advance'    => 1,
    ]);

    $result = LeaveBalanceService::check(
        $type->leave_type_id, $emp->id, '2026-12-21', 8
    );

    expect($result['ok'])->toBeTrue()
        ->and($result['requires_approval'])->toBeTrue()
        ->and($result['advance_days'])->toBe(3.0);
});

it('avans limiti aşılırsa engeller', function () {
    $type = makeLeaveType([
        'used_in_annual_leave' => 1,
        'negative_days'        => 5,
    ]);
    $emp = makeEmployee();

    LeaveBalance::create([
        'employee_id'      => $emp->id,
        'leave_type_id'    => $type->leave_type_id,
        'year'             => 2026,
        'entitlement_days' => 5,
        'used_balance'     => 0,
        'allow_advance'    => 1,
    ]);

    $result = LeaveBalanceService::check(
        $type->leave_type_id, $emp->id, '2026-12-21', 15
    );

    expect($result['ok'])->toBeFalse()
        ->and($result['message'])->toContain('Avans limiti aşıldı');
});
