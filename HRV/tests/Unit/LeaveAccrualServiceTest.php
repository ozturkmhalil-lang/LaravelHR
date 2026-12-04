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


// ══════════════════════════════════════
// periodStart — anchor mantığı
// ══════════════════════════════════════

it('hire_date anchor yıl dönümünü döner', function () {
    $type = makeLeaveType(['accrual_anchor' => 'hire_date']);
    $emp  = makeEmployee(['hired_on' => '2020-03-15']);

    $start = LeaveAccrualService::periodStart($emp, $type);

    expect($start->format('m-d'))->toBe('03-15');
});

it('calendar_year anchor 1 Ocak döner', function () {
    $type = makeLeaveType(['accrual_anchor' => 'calendar_year']);
    $emp  = makeEmployee(['hired_on' => '2020-03-15']);

    $start = LeaveAccrualService::periodStart($emp, $type);

    expect($start->format('m-d'))->toBe('01-01');
});

it('period_end yıllık dönem sonunu döner', function () {
    $type = makeLeaveType([
        'accrual_anchor' => 'hire_date',
        'accrual_timing' => 'period_end',
        'accrual_period' => 'yearly',
    ]);
    $emp = makeEmployee(['hired_on' => '2020-03-15']);

    $start = LeaveAccrualService::periodStart($emp, $type);

    // Yıl dönümünden 1 yıl sonra, 1 gün önce → 14 Mart
    expect($start->format('m-d'))->toBe('03-14');
});

// ══════════════════════════════════════
// pendingList — entegrasyon
// ══════════════════════════════════════

it('yıl dönümü gelmiş çalışanı listeler', function () {
    $rule = makeRule(['is_default' => 1]);

    makeLeaveType([
        'rule_id'            => $rule->id,
        'min_seniority_days' => 0,
        'accrual_anchor'     => 'hire_date',
        'accrual_period'     => 'yearly',
        'default_days'       => 14,
    ]);

    makeEmployee([
        'hired_on'      => now()->subYears(1)->startOfDay(),
        'leave_rule_id' => $rule->id,
    ]);

    $pending = LeaveAccrualService::pendingList();

    expect($pending)->toHaveCount(1)
        ->and($pending[0]['days'])->toBe(14.0);
});

it('kıdem kapısı açılmamış çalışanı listelemez', function () {
    $rule = makeRule(['is_default' => 1]);

    makeLeaveType([
        'rule_id'            => $rule->id,
        'min_seniority_days' => 365,
        'default_days'       => 14,
    ]);

    makeEmployee([
        'hired_on'      => now()->subMonths(3),
        'leave_rule_id' => $rule->id,
    ]);

    expect(LeaveAccrualService::pendingList())->toBeEmpty();
});

it('izin türü pasifse listelemez', function () {
    $rule = makeRule(['is_default' => 1]);

    makeLeaveType([
        'rule_id'            => $rule->id,
        'min_seniority_days' => 0,
        'default_days'       => 14,
        'is_active'          => 0,
    ]);

    makeEmployee([
        'hired_on'      => now()->subYears(1),
        'leave_rule_id' => $rule->id,
    ]);

    expect(LeaveAccrualService::pendingList())->toBeEmpty();
});

it('kural pasifse listelemez', function () {
    $rule = makeRule(['is_default' => 1, 'is_active' => 0]);

    makeLeaveType([
        'rule_id'            => $rule->id,
        'min_seniority_days' => 0,
        'default_days'       => 14,
    ]);

    makeEmployee([
        'hired_on'      => now()->subYears(1),
        'leave_rule_id' => $rule->id,
    ]);

    expect(LeaveAccrualService::pendingList())->toBeEmpty();
});

// ══════════════════════════════════════
// accrue — idempotency
// ══════════════════════════════════════

it('tahakkuk bakiye oluşturur', function () {
    $rule = makeRule(['is_default' => 1]);

    $type = makeLeaveType([
        'rule_id'            => $rule->id,
        'min_seniority_days' => 0,
        'accrual_anchor'     => 'hire_date',
        'default_days'       => 14,
    ]);

    $emp = makeEmployee([
        'hired_on'      => now()->subYears(1)->startOfDay(),
        'leave_rule_id' => $rule->id,
    ]);

    $rows   = LeaveAccrualService::pendingList();
    $result = LeaveAccrualService::accrue($rows, 'manual');

    expect($result['created'])->toBe(1);

    $this->assertDatabaseHas('leave_balances', [
        'employee_id'      => $emp->id,
        'leave_type_id'    => $type->leave_type_id,
        'entitlement_days' => 14,
    ]);

    $this->assertDatabaseHas('leave_accrual_logs', [
        'employee_id'   => $emp->id,
        'leave_type_id' => $type->leave_type_id,
        'days'          => 14,
    ]);
});

it('iki kez çalıştırınca çift kayıt oluşturmaz', function () {
    $rule = makeRule(['is_default' => 1]);

    makeLeaveType([
        'rule_id'            => $rule->id,
        'min_seniority_days' => 0,
        'accrual_anchor'     => 'hire_date',
        'default_days'       => 14,
    ]);

    makeEmployee([
        'hired_on'      => now()->subYears(1)->startOfDay(),
        'leave_rule_id' => $rule->id,
    ]);

    // 1. çalıştırma
    LeaveAccrualService::accrue(LeaveAccrualService::pendingList(), 'manual');

    // 2. çalıştırma
    $second = LeaveAccrualService::accrue(LeaveAccrualService::pendingList(), 'manual');

    expect($second['created'])->toBe(0)
        ->and($second['updated'])->toBe(0);

    // Sadece 1 bakiye satırı olmalı
    $this->assertDatabaseCount('leave_balances', 1);
    $this->assertDatabaseCount('leave_accrual_logs', 1);
});

it('pendingList tahakkuk sonrası boşalır', function () {
    $rule = makeRule(['is_default' => 1]);

    makeLeaveType([
        'rule_id'            => $rule->id,
        'min_seniority_days' => 0,
        'accrual_anchor'     => 'hire_date',
        'default_days'       => 14,
    ]);

    makeEmployee([
        'hired_on'      => now()->subYears(1)->startOfDay(),
        'leave_rule_id' => $rule->id,
    ]);

    expect(LeaveAccrualService::pendingList())->toHaveCount(1);

    LeaveAccrualService::accrue(LeaveAccrualService::pendingList(), 'manual');

    expect(LeaveAccrualService::pendingList())->toBeEmpty();
});

