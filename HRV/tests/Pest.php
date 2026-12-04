<?php

use App\Models\Employee;
use App\Models\Holiday;
use App\Models\LeaveRule;
use App\Models\LeaveType;
use App\Models\Shift;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(Tests\TestCase::class, RefreshDatabase::class)->in('Unit', 'Feature');

/**
 * Test vardiyası
 */
function makeShift(array $overrides = []): Shift
{
    return Shift::create(array_merge([
        'name'      => 'Test Vardiya',
        'code'      => 'TEST-' . uniqid(),
        'mon'       => 1,
        'tue'       => 1,
        'wed'       => 1,
        'thu'       => 1,
        'fri'       => 1,
        'sat'       => 0,
        'sun'       => 0,
        'is_active' => 1,
    ], $overrides));
}

/**
 * Test çalışanı
 */
function makeEmployee(array $overrides = []): Employee
{
    return Employee::create(array_merge([
        'employee_id' => 'T' . uniqid(),
        'first_name'  => 'Test',
        'sur_name'    => 'User',
        'identity_no' => (string) random_int(10000000000, 99999999999),
        'hired_on'    => '2020-01-01',
        'is_active'   => 'active',
    ], $overrides));
}

/**
 * Test kuralı
 */
function makeRule(array $overrides = []): LeaveRule
{
    // Yeni genel kural oluşturulacaksa, mevcut genel kuralı kaldır
    if (!empty($overrides['is_default'])) {
        LeaveRule::where('is_default', 1)->update(['is_default' => 0]);
    }

    return LeaveRule::create(array_merge([
        'code'       => 'TEST-' . uniqid(),
        'name'       => 'Test Kuralı',
        'is_active'  => 1,
        'is_default' => 0,
    ], $overrides));
}


/**
 * Test izin türü
 */
function makeLeaveType(array $overrides = []): LeaveType
{
    $rule = $overrides['rule_id'] ?? null;

    if (!$rule) {
        $rule = makeRule()->id;
    }

    return LeaveType::create(array_merge([
        'rule_id'              => $rule,
        'name'                 => 'Test İzin',
        'code'                 => 'LT-' . uniqid(),
        'unit'                 => 'day',
        'day_type'             => 'business_day',
        'module'               => 'leave',
        'default_days'         => 0,
        'min_seniority_days'   => 0,
        'accrual_period'       => 'yearly',
        'accrual_timing'       => 'period_start',
        'accrual_anchor'       => 'hire_date',
        'used_in_annual_leave' => 0,
        'is_active'            => 1,
    ], $overrides));
}
