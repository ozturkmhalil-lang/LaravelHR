<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Employee extends Model
{
    use HasFactory;

    protected $table = 'employees';

    protected $primaryKey = 'id';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = true;

    protected $fillable = [
        // Sekme 1
        'employee_id',
        'photo',
        'first_name',
        'middle_name',
        'sur_name',
        'company_main_id',
        'main_department_id',
        'sub_department_id',
        'job_title_id',
        'employment_type',
        'contract_type',
        'manager_id',
        'grade_id',
        'reports_to_id',
        'collar_id',
        'shift_id',
        'hired_on',
        'is_active',
        'probation_end_date',
        'termination_date',
        'termination_reason',
        // Sekme 2
        'identity_no',
        'social_security_no',
        'gender',
        'birth_date',
        'birth_place',
        'marital_status',
        'nationality',
        'education_status_id',
        'field_of_study',
        'graduation_school',
        'languages',
        'about',
        'email',
        'phone_cell',
        'adress',
        'address_city',
        'address_country',
        'passport_no',
        'passport_expiry',
        'military_status',
        'disability_status',
        'disability_rate',
        'phone_emergency',
        'phone_emergency_name',
        // Sekme 3
        'overtime',
        'suggestion_memb',
        'lang',
        'salary_amount',
        'salary_currency',
        'bank_name',
        'bank_iban',
        'payroll_id',
        'time_attendace_id',
        'cost_center_id',
        'last_login_at',
        'created_by',
        'updated_by',
    ];

    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'created_at'          => 'datetime',
        'updated_at'          => 'datetime',
        'last_login_at'       => 'datetime',
        'hired_on'            => 'date',
        'birth_date'          => 'date',
        'probation_end_date'  => 'date',
        'termination_date'    => 'date',
        'passport_expiry'     => 'date',
        'salary_amount'       => 'decimal:2',
        'disability_rate'     => 'decimal:2',
        'overtime'             => 'boolean',
        'suggestion_memb'     => 'boolean',
    ];

    /*
     | is_active ENUM('active','inactive') — Model'de cast YOK.
     | Livewire'da manuel 'active'/'inactive' çevrimi yapılır.
     | Raw ENUM değeri getRawOriginal('is_active') ile okunur.
     */

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_main_id', 'company_id');
    }
    public function jobTitle(): BelongsTo
    {
        return $this->belongsTo(JobTitle::class, 'job_title_id', 'job_title_id');
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'manager_id', 'id');
    }

    public function reportsTo(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'reports_to_id', 'id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'created_by', 'id');
    }
}
