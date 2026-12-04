<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;

/**
 * @property int $id
 * @property string $employee_id
 * @property string|null $photo
 * @property string $first_name
 * @property string|null $middle_name
 * @property string $sur_name
 * @property int|null $company_main_id
 * @property string|null $main_department_id
 * @property string|null $sub_department_id
 * @property int|null $job_title_id
 * @property string|null $employment_type
 * @property string|null $contract_type
 * @property int|null $manager_id
 * @property int|null $grade_id
 * @property int|null $reports_to_id
 * @property string|null $collar_id
 * @property int|null $shift_id
 * @property \Illuminate\Support\Carbon|null $hired_on
 * @property string $is_active
 * @property \Illuminate\Support\Carbon|null $probation_end_date
 * @property \Illuminate\Support\Carbon|null $termination_date
 * @property string|null $termination_reason
 * @property string|null $identity_no
 * @property string|null $password
 * @property string|null $remember_token
 * @property string|null $social_security_no
 * @property string|null $gender
 * @property \Illuminate\Support\Carbon|null $birth_date
 * @property string|null $birth_place
 * @property string|null $marital_status
 * @property string|null $nationality
 * @property int|null $education_status_id
 * @property string|null $field_of_study
 * @property string|null $graduation_school
 * @property string|null $languages
 * @property string|null $about
 * @property string|null $email
 * @property string|null $phone_cell
 * @property string|null $adress
 * @property string|null $address_city
 * @property string|null $address_country
 * @property string|null $passport_no
 * @property \Illuminate\Support\Carbon|null $passport_expiry
 * @property string|null $military_status
 * @property string|null $disability_status
 * @property float|null $disability_rate
 * @property string|null $phone_emergency
 * @property string|null $phone_emergency_name
 * @property bool $overtime
 * @property bool $suggestion_memb
 * @property string|null $lang
 * @property float|null $salary_amount
 * @property string|null $salary_currency
 * @property string|null $bank_name
 * @property string|null $bank_iban
 * @property string|null $payroll_id
 * @property string|null $time_attendace_id
 * @property int|null $cost_center_id
 * @property \Illuminate\Support\Carbon|null $last_login_at
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 *
 * @property-read \App\Models\Shift|null $shift
 * @property-read \App\Models\Company|null $company
 * @property-read \App\Models\JobTitle|null $jobTitle
 * @property-read \App\Models\Employee|null $manager
 * @property-read \App\Models\Employee|null $reportsTo
 * @property-read \App\Models\Employee|null $creator
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Models\Leave[] $leaves
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Models\LeaveBalance[] $leaveBalances
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Models\EmployeeChecklistItem[] $checklistItems
 * @property-read string $full_name
 */
class Employee extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'employees';

    protected $primaryKey = 'id';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = true;

    /**
     * Giriş alanı — TC Kimlik No
     */
    public function username()
    {
        return 'identity_no';
    }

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
        'password',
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
        'leave_rule_id',   // ← ekle
    ];

    public function leaveRule()
    {
        return $this->belongsTo(LeaveRule::class, 'leave_rule_id', 'id');
    }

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
        'overtime'            => 'boolean',
        'suggestion_memb'     => 'boolean',
        'shift_id'            => 'integer',
        'password'            => 'hashed',
    ];

    /*
     | is_active ENUM('active','inactive') — Model'de cast YOK.
     | Livewire'da manuel 'active'/'inactive' çevrimi yapılır.
     | Raw ENUM değeri getRawOriginal('is_active') ile okunur.
     */

    // ── İlişkiler ──

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class, 'shift_id', 'id');
    }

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

    public function leaves(): HasMany
    {
        return $this->hasMany(Leave::class, 'employee_id', 'id');
    }

    public function leaveBalances(): HasMany
    {
        return $this->hasMany(LeaveBalance::class, 'employee_id', 'id');
    }

    public function checklistItems(): HasMany
    {
        return $this->hasMany(EmployeeChecklistItem::class, 'employee_id', 'id');
    }

    // ── Yardımcılar ──

    /**
     * Tam ad
     */
    public function getFullNameAttribute(): string
    {
        return trim(($this->first_name ?? '') . ' ' . ($this->middle_name ?? '') . ' ' . ($this->sur_name ?? ''));
    }

        /**
     * Ad, soyad, tam ad, sicil veya TC ile ara
     */
    public function scopeSearchByName($query, ?string $term)
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function ($q) use ($term) {
            $q->where('first_name', 'like', "%{$term}%")
            ->orWhere('sur_name', 'like', "%{$term}%")
            ->orWhere('employee_id', 'like', "%{$term}%")
            ->orWhere('identity_no', 'like', "%{$term}%")
            ->orWhereRaw("CONCAT(first_name, ' ', sur_name) LIKE ?", ["%{$term}%"])
            ->orWhereRaw("CONCAT(sur_name, ' ', first_name) LIKE ?", ["%{$term}%"]);
        });
    }


    /**
     * Aktif mi?
     */
    public function isActive(): bool
    {
        return $this->getRawOriginal('is_active') === 'active';
    }

    /**
     * Şifresi var mı? (kayıt olmuş mu)
     */
    public function hasPassword(): bool
    {
        return !empty($this->password);
    }
}
