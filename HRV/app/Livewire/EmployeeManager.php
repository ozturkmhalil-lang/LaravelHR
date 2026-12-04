<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use Livewire\Attributes\Computed;
use App\Models\Employee;
use App\Models\Company;
use App\Models\Department;
use App\Models\SubDepartment;
use App\Models\JobTitle;
use App\Models\Shift;
use App\Models\LeaveRule;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Mail\EmployeePasswordReset;

class EmployeeManager extends Component
{
    use WithPagination;
    use WithFileUploads;

    // Filtre & arama
    public $search = '';
    public $filterStatus = '';
    public $filterCompany = '';
    public $filterDepartment = '';
    public $perPage = 10;
    protected $paginationTheme = 'bootstrap';

    // Şifre sıfırlama onayı
    public $confirmingReset = false;
    public $resetId;

    // Sıralama
    public $sortField = 'id';
    public $sortDirection = 'desc';

    // Modal kontrolü
    public $modalOpen = false;
    public $editMode = false;

    // Aktif sekme
    public $activeTab = 'tab-employment';

    // ── Şifre silme onay modalı ──
    public $confirmingClearPassword = false;
    public $clearPasswordId = null;

    // Foto önizleme
    public $photoPreviewOpen = false;

    // ── Sekme 1: İstihdam & Organizasyon ──
    public $id;
    public $employee_id;
    public $photo;
    public $photoFile;
    public $first_name;
    public $middle_name;
    public $sur_name;
    public $company_main_id;
    public $main_department_id;
    public $sub_department_id;
    public $job_title_id;
    public $employment_type = 'full_time';
    public $contract_type = 'permanent';
    public $manager_id;
    public $grade_id;
    public $reports_to_id;
    public $collar_id = 'white';
    public $shift_id;
    public $leave_rule_id = '';        // ← TEK TANIM
    public $hired_on;
    public $is_active = true;
    public $probation_end_date;
    public $termination_date;
    public $termination_reason;

    // ── Sekme 2: Kişisel Bilgiler ──
    public $identity_no;
    public $social_security_no;
    public $gender;
    public $birth_date;
    public $birth_place;
    public $marital_status;
    public $nationality;
    public $education_status_id;
    public $field_of_study;
    public $graduation_school;
    public $languages;
    public $about;
    public $email;
    public $phone_cell;
    public $adress;
    public $address_city;
    public $address_country = 'TR';
    public $passport_no;
    public $passport_expiry;
    public $military_status;
    public $disability_status = 'none';
    public $disability_rate;
    public $phone_emergency;
    public $phone_emergency_name;

    // ── Sekme 3: Sistem & Hesap ──
    public $overtime = false;
    public $suggestion_memb = false;
    public $lang = 'tr';
    public $salary_amount;
    public $salary_currency = 'TRY';
    public $bank_name;
    public $bank_iban;
    public $payroll_id;
    public $time_attendace_id;
    public $cost_center_id;
    public $last_login_at;
    public $created_by;
    public $updated_by;

    // Silme onayı modalı
    public $confirmingDelete = false;
    public $deleteId;

    // Toplu seçim
    public $selected = [];
    public $selectAll = false;

    // Dropdown listeleri
    public $companies = [];
    public $managers = [];
    public $jobTitles = [];
    public $departments = [];
    public $subDepartments = [];

    // ══════════════════════════════════════
    // ÜLKE / ŞEHİR (config tabanlı)
    // ══════════════════════════════════════

    #[Computed]
    public function countries(): array
    {
        return config('locations.countries', []);
    }

    #[Computed]
    public function cities(): array
    {
        return config("locations.cities.{$this->address_country}", []);
    }

    #[Computed]
    public function leaveRules()
    {
        return LeaveRule::where('is_active', 1)->orderBy('name')->get();
    }

    public function updatedAddressCountry(): void
    {
        $this->address_city = '';
    }

    public function updatedAddressCity(): void
    {
        $this->address_city = $this->normalizeCity($this->address_city);
        $this->resetValidation('address_city');
    }

    private function normalizeCity(?string $value): string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return '';
        }

        $cities = config("locations.cities.{$this->address_country}", []);

        foreach ($cities as $city) {
            if (mb_strtolower($city, 'UTF-8') === mb_strtolower($value, 'UTF-8')) {
                return $city;
            }
        }

        return mb_convert_case($value, MB_CASE_TITLE, 'UTF-8');
    }

    // ══════════════════════════════════════
    // ŞİFRE İŞLEMLERİ
    // ══════════════════════════════════════

    public function confirmClearPassword($id)
    {
        $this->clearPasswordId = $id;
        $this->confirmingClearPassword = true;
    }

    public function cancelClearPassword()
    {
        $this->confirmingClearPassword = false;
        $this->clearPasswordId = null;
    }

    public function clearPassword()
    {
        $emp = Employee::findOrFail($this->clearPasswordId);

        if ($emp->id === auth()->id()) {
            $this->confirmingClearPassword = false;
            $this->clearPasswordId = null;

            session()->flash('message', 'Kendi şifrenizi bu ekrandan silemezsiniz. Profil menüsünden "Şifre Değiştir" seçeneğini kullanın.');
            return;
        }

        $emp->password = null;
        $emp->save();

        if (\Schema::hasTable('sessions')) {
            \DB::table('sessions')->where('user_id', $emp->id)->delete();
        }

        $this->confirmingClearPassword = false;
        $this->clearPasswordId = null;
        $this->activeTab = 'tab-password';

        session()->flash('message', $emp->first_name . ' ' . $emp->sur_name . ' kullanıcısının şifresi silindi. Kullanıcı yeniden kayıt olmalıdır.');
    }

    // ══════════════════════════════════════
    // DOĞRULAMA
    // ══════════════════════════════════════

    protected function rules()
    {
        $employeeIdUnique = 'required|string|max:50|unique:employees,employee_id';
        if ($this->editMode && $this->id) {
            $employeeIdUnique = 'required|string|max:50|unique:employees,employee_id,' . $this->id . ',id';
        }

        $emailUnique = 'nullable|email|unique:employees,email';
        if ($this->editMode && $this->id) {
            $emailUnique = 'nullable|email|unique:employees,email,' . $this->id . ',id';
        }

        return [
            // Sekme 1
            'employee_id'           => $employeeIdUnique,
            'first_name'            => 'required|string|min:2|max:100',
            'middle_name'           => 'nullable|string|max:100',
            'sur_name'              => 'required|string|min:2|max:100',
            'company_main_id'       => 'nullable|exists:companies,company_id',
            'main_department_id'    => 'nullable|string|max:150',
            'sub_department_id'     => 'nullable|string|max:150',
            'job_title_id'          => 'nullable|integer',
            'employment_type'       => 'required|in:full_time,part_time,contract,intern,temporary',
            'contract_type'         => 'required|in:permanent,fixed_term,probation,freelance',
            'manager_id'            => 'nullable|integer',
            'grade_id'              => 'nullable|integer',
            'reports_to_id'         => 'nullable|integer',
            'collar_id'             => 'required|in:white,blue,no_collar',
            'shift_id'              => 'required|exists:shifts,id',
            'leave_rule_id'         => 'nullable|exists:leave_rules,id',
            'hired_on'              => 'required|date',
            'is_active'             => 'boolean',
            'probation_end_date'    => 'nullable|date',
            'termination_date'      => 'nullable|date',
            'termination_reason'    => 'nullable|string|max:1000',
            'photoFile'             => 'nullable|image|max:4096',
            'photo'                 => 'nullable|string|max:255',

            // Sekme 2
            'identity_no'           => 'required|string|max:50',
            'social_security_no'    => 'nullable|string|max:50',
            'gender'                => 'nullable|in:male,female,other',
            'birth_date'            => 'nullable|date',
            'birth_place'           => 'nullable|string|max:150',
            'marital_status'        => 'nullable|in:single,married,divorced,widowed',
            'nationality'           => 'nullable|string|max:100',
            'education_status_id'   => 'nullable|integer',
            'field_of_study'        => 'nullable|string|max:150',
            'graduation_school'     => 'nullable|string|max:150',
            'languages'             => 'nullable|string|max:255',
            'about'                 => 'nullable|string|max:2000',
            'email'                 => $emailUnique,
            'phone_cell'            => 'nullable|string|max:50',
            'adress'                => 'nullable|string|max:500',
            'address_country'       => ['required', Rule::in(array_keys(config('locations.countries', [])))],
            'address_city'          => [
                'nullable',
                function ($attribute, $value, $fail) {
                    $allowed = config("locations.cities.{$this->address_country}", []);

                    if (!empty($allowed) && !in_array($value, $allowed, true)) {
                        $fail('Lütfen listeden bir şehir seçin.');
                        return;
                    }

                    if (empty($allowed) && mb_strlen((string) $value) > 100) {
                        $fail('Şehir adı en fazla 100 karakter olabilir.');
                    }
                },
            ],
            'passport_no'           => 'nullable|string|max:50',
            'passport_expiry'       => 'nullable|date',
            'military_status'       => 'nullable|in:completed,exempt,postponed,not_applicable',
            'disability_status'     => 'nullable|in:none,partial,full',
            'disability_rate'       => 'nullable|numeric|min:0|max:100',
            'phone_emergency'       => 'nullable|string|max:50',
            'phone_emergency_name'  => 'nullable|string|max:150',

            // Sekme 3
            'overtime'              => 'boolean',
            'suggestion_memb'       => 'boolean',
            'lang'                  => 'required|string|in:tr,en,de,fr,es',
            'salary_amount'         => 'nullable|numeric|min:0',
            'salary_currency'       => 'required|in:TRY,USD,EUR,GBP',
            'bank_name'             => 'nullable|string|max:150',
            'bank_iban'             => 'nullable|string|max:50',
            'payroll_id'            => 'nullable|string|max:50',
            'time_attendace_id'     => 'nullable|string|max:50',
            'cost_center_id'        => 'nullable|string|max:50',
        ];
    }

    protected $messages = [
        'employee_id.required'      => 'Çalışan No zorunludur.',
        'employee_id.unique'        => 'Bu Çalışan No zaten kayıtlı.',
        'first_name.required'       => 'Ad zorunludur.',
        'first_name.min'            => 'Ad en az 2 karakter olmalıdır.',
        'hired_on.required'         => 'İşe giriş tarihi zorunludur.',
        'identity_no.required'      => 'TC Kimlik No zorunludur.',
        'sur_name.required'         => 'Soyad zorunludur.',
        'sur_name.min'              => 'Soyad en az 2 karakter olmalıdır.',
        'email.email'               => 'Geçerli bir e-posta giriniz.',
        'email.unique'              => 'Bu e-posta zaten kayıtlı.',
        'employment_type.in'        => 'Geçersiz istihdam türü.',
        'contract_type.in'          => 'Geçersiz sözleşme türü.',
        'collar_id.in'              => 'Geçersiz yaka türü.',
        'salary_currency.in'        => 'Geçersiz para birimi.',
        'lang.in'                   => 'Geçersiz dil.',
        'shift_id.required'         => 'Vardiya seçimi zorunludur.',
        'shift_id.exists'           => 'Seçilen vardiya geçersiz.',
        'leave_rule_id.exists'      => 'Seçilen izin kuralı geçersiz.',
        'address_country.required'  => 'Ülke seçimi zorunludur.',
        'address_country.in'        => 'Lütfen listeden bir ülke seçin.',
        'address_city.in'           => 'Lütfen listeden bir şehir seçin.',
    ];

    // ══════════════════════════════════════
    // FİLTRELER
    // ══════════════════════════════════════

    public function updatingSearch()
    {
        $this->resetPage();
        $this->selected = [];
        $this->selectAll = false;
    }

    public function updatingFilterStatus()
    {
        $this->resetPage();
        $this->selected = [];
        $this->selectAll = false;
    }

    public function updatingFilterCompany()
    {
        $this->resetPage();
        $this->selected = [];
        $this->selectAll = false;
    }

    public function updatingFilterDepartment()
    {
        $this->resetPage();
        $this->selected = [];
        $this->selectAll = false;
    }

    public function resetFilters()
    {
        $this->search           = '';
        $this->filterStatus     = '';
        $this->filterCompany    = '';
        $this->filterDepartment = '';
        $this->resetPage();
    }

    #[Computed]
    public function companyOptions()
    {
        return Company::select('company_id', 'company_name')
            ->orderBy('company_name')
            ->get();
    }

    #[Computed]
    public function departmentOptions()
    {
        return Department::where('is_active', true)
            ->orderBy('name')
            ->pluck('name');
    }

    #[Computed]
    public function shifts()
    {
        return Shift::where('is_active', true)->orderBy('name')->get();
    }

    #[Computed]
    public function hasShifts(): bool
    {
        return $this->shifts->isNotEmpty();
    }

    // ══════════════════════════════════════
    // DEPARTMAN / FOTO / SEÇİM
    // ══════════════════════════════════════

    public function updatedMainDepartmentId($value)
    {
        $this->sub_department_id = '';
        $this->loadSubDepartments($value);
    }

    protected function loadSubDepartments($departmentName)
    {
        if (!$departmentName) {
            $this->subDepartments = collect();
            return;
        }

        $dept = Department::where('name', $departmentName)->first();

        $this->subDepartments = $dept
            ? SubDepartment::where('department_id', $dept->department_id)
                ->where('is_active', true)
                ->orderBy('name')
                ->get()
            : collect();
    }

    public function updatedPhotoFile()
    {
        $this->validate([
            'photoFile' => 'image|max:4096',
        ], [
            'photoFile.image' => 'Lütfen bir resim dosyası yükleyin.',
            'photoFile.max'   => 'Dosya boyutu 4 MB\'dan küçük olmalıdır.',
        ]);

        $path = $this->photoFile->store('photos', 'public');
        $this->photo = $path;
        $this->photoFile = null;
    }

    public function updatedSelectAll($value)
    {
        if ($value) {
            $this->selected = Employee::pluck('id')->map(fn($id) => (string) $id)->toArray();
        } else {
            $this->selected = [];
        }
    }

    public function sortByField($field)
    {
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
    }

    // ══════════════════════════════════════
    // MODAL
    // ══════════════════════════════════════

    public function openModal()
    {
        $this->resetForm();
        $this->editMode = false;
        $this->activeTab = 'tab-employment';
        $this->loadDropdowns();
        $this->modalOpen = true;
    }

    public function closeModal()
    {
        $this->modalOpen = false;
        $this->resetForm();
        $this->resetValidation();
        $this->photoPreviewOpen = false;
    }

    public function resetForm()
    {
        $this->reset([
            // Sekme 1
            'id', 'employee_id', 'photo', 'photoFile',
            'first_name', 'middle_name', 'sur_name',
            'company_main_id', 'main_department_id', 'sub_department_id', 'job_title_id',
            'employment_type', 'contract_type', 'manager_id', 'grade_id', 'reports_to_id',
            'collar_id', 'shift_id', 'leave_rule_id', 'hired_on', 'is_active',
            'probation_end_date', 'termination_date', 'termination_reason',
            // Sekme 2
            'identity_no', 'social_security_no', 'gender', 'birth_date', 'birth_place',
            'marital_status', 'nationality', 'education_status_id', 'field_of_study',
            'graduation_school', 'languages', 'about', 'email', 'phone_cell', 'adress',
            'address_city', 'address_country', 'passport_no', 'passport_expiry',
            'military_status', 'disability_status', 'disability_rate',
            'phone_emergency', 'phone_emergency_name',
            // Sekme 3
            'overtime', 'suggestion_memb', 'lang', 'salary_amount', 'salary_currency',
            'bank_name', 'bank_iban', 'payroll_id', 'time_attendace_id', 'cost_center_id',
            'last_login_at', 'created_by', 'updated_by', 'photoPreviewOpen',
        ]);

        // Varsayılanlar
        $this->employment_type   = 'full_time';
        $this->contract_type     = 'permanent';
        $this->collar_id         = 'white';
        $this->is_active         = true;
        $this->disability_status = 'none';
        $this->overtime          = false;
        $this->suggestion_memb   = false;
        $this->lang              = 'tr';
        $this->salary_currency   = 'TRY';
        $this->address_country   = 'TR';
        $this->address_city      = '';
        $this->photoFile         = null;
        $this->activeTab         = 'tab-employment';
        $this->subDepartments    = collect();
        $this->shift_id          = '';
        $this->leave_rule_id     = '';
    }

    protected function loadDropdowns()
    {
        $this->companies = Company::select('company_id', 'company_name')
            ->orderBy('company_name')
            ->get();

        $query = Employee::select('id', 'first_name', 'sur_name', 'employee_id');
        if ($this->editMode && $this->id) {
            $query->where('id', '!=', $this->id);
        }
        $this->managers = $query->orderBy('first_name')->get();

        $this->jobTitles = JobTitle::select('job_title_id', 'name', 'department_id')
            ->with('departmentRelation')
            ->where('is_active', 1)
            ->orderBy('name')
            ->get();

        $this->departments = Department::where('is_active', true)
            ->orderBy('name')
            ->get();

        $this->loadSubDepartments($this->main_department_id);
    }

    // ══════════════════════════════════════
    // KAYIT
    // ══════════════════════════════════════

    public function store()
    {
        if (!$this->hasShifts) {
            session()->flash('error', 'Sistemde tanımlı vardiya yok. Önce vardiya tanımlamalısınız.');
            return;
        }

        $validated = $this->validate();

        $validated['is_active'] = $validated['is_active'] ? 'active' : 'inactive';
        unset($validated['photoFile']);

        foreach (['company_main_id', 'manager_id', 'reports_to_id', 'grade_id',
                  'main_department_id', 'sub_department_id', 'job_title_id',
                  'cost_center_id', 'education_status_id', 'leave_rule_id'] as $fk) {
            if (empty($validated[$fk])) {
                $validated[$fk] = null;
            }
        }

        Employee::create($validated);

        $this->closeModal();
        session()->flash('message', 'Çalışan başarıyla oluşturuldu.');
    }

    public function edit($id)
    {
        $emp = Employee::findOrFail($id);

        // Sekme 1
        $this->id                    = $emp->id;
        $this->employee_id           = $emp->employee_id;
        $this->photo                 = $emp->photo;
        $this->first_name            = $emp->first_name;
        $this->middle_name           = $emp->middle_name;
        $this->sur_name              = $emp->sur_name;
        $this->company_main_id       = $emp->company_main_id;
        $this->main_department_id    = $emp->main_department_id;
        $this->sub_department_id     = $emp->sub_department_id;
        $this->job_title_id          = $emp->job_title_id;
        $this->employment_type       = $emp->employment_type ?? 'full_time';
        $this->contract_type         = $emp->contract_type ?? 'permanent';
        $this->manager_id            = $emp->manager_id;
        $this->grade_id              = $emp->grade_id;
        $this->reports_to_id         = $emp->reports_to_id;
        $this->collar_id             = $emp->collar_id ?? 'white';
        $this->shift_id              = $emp->shift_id;
        $this->leave_rule_id         = $emp->leave_rule_id ?? '';
        $this->hired_on              = $emp->hired_on?->format('Y-m-d');
        $this->is_active             = $emp->getRawOriginal('is_active') === 'active';
        $this->probation_end_date    = $emp->probation_end_date?->format('Y-m-d');
        $this->termination_date      = $emp->termination_date?->format('Y-m-d');
        $this->termination_reason    = $emp->termination_reason;

        // Sekme 2
        $this->identity_no           = $emp->identity_no;
        $this->social_security_no    = $emp->social_security_no;
        $this->gender                = $emp->gender;
        $this->birth_date            = $emp->birth_date?->format('Y-m-d');
        $this->birth_place           = $emp->birth_place;
        $this->marital_status        = $emp->marital_status;
        $this->nationality           = $emp->nationality;
        $this->education_status_id   = $emp->education_status_id;
        $this->field_of_study        = $emp->field_of_study;
        $this->graduation_school     = $emp->graduation_school;
        $this->languages             = $emp->languages;
        $this->about                 = $emp->about;
        $this->email                 = $emp->email;
        $this->phone_cell            = $emp->phone_cell;
        $this->adress                = $emp->adress;
        $this->address_country       = $emp->address_country ?: 'TR';
        $this->address_city          = $emp->address_city;
        $this->passport_no           = $emp->passport_no;
        $this->passport_expiry       = $emp->passport_expiry?->format('Y-m-d');
        $this->military_status       = $emp->military_status;
        $this->disability_status     = $emp->disability_status ?? 'none';
        $this->disability_rate       = $emp->disability_rate;
        $this->phone_emergency       = $emp->phone_emergency;
        $this->phone_emergency_name  = $emp->phone_emergency_name;

        // Sekme 3
        $this->overtime              = (bool) $emp->overtime;
        $this->suggestion_memb       = (bool) $emp->suggestion_memb;
        $this->lang                  = $emp->lang ?? 'tr';
        $this->salary_amount         = $emp->salary_amount;
        $this->salary_currency       = $emp->salary_currency ?? 'TRY';
        $this->bank_name             = $emp->bank_name;
        $this->bank_iban             = $emp->bank_iban;
        $this->payroll_id            = $emp->payroll_id;
        $this->time_attendace_id     = $emp->time_attendace_id;
        $this->cost_center_id        = $emp->cost_center_id;

        $this->editMode  = true;
        $this->activeTab = 'tab-employment';
        $this->loadDropdowns();
        $this->modalOpen = true;
    }

    public function update()
    {
        $validated = $this->validate();

        $emp = Employee::findOrFail($this->id);

        $validated['is_active'] = $validated['is_active'] ? 'active' : 'inactive';
        unset($validated['photoFile']);

        foreach (['company_main_id', 'manager_id', 'reports_to_id', 'grade_id',
                  'main_department_id', 'sub_department_id', 'job_title_id',
                  'cost_center_id', 'education_status_id', 'leave_rule_id'] as $fk) {
            if (empty($validated[$fk])) {
                $validated[$fk] = null;
            }
        }

        $emp->update($validated);

        $this->closeModal();
        session()->flash('message', 'Çalışan başarıyla güncellendi.');
    }

    // ══════════════════════════════════════
    // SİLME
    // ══════════════════════════════════════

    public function confirmDelete($id)
    {
        $this->deleteId         = $id;
        $this->confirmingDelete = true;
    }

    public function delete()
    {
        Employee::findOrFail($this->deleteId)->delete();

        $this->confirmingDelete = false;
        $this->deleteId         = null;

        session()->flash('message', 'Çalışan silindi.');
    }

    public function cancelDelete()
    {
        $this->confirmingDelete = false;
        $this->deleteId         = null;
    }

    // ══════════════════════════════════════
    // ŞİFRE SIFIRLAMA
    // ══════════════════════════════════════

    public function confirmResetLink($id)
    {
        $this->resetId         = $id;
        $this->confirmingReset = true;
    }

    public function cancelResetLink()
    {
        $this->confirmingReset = false;
        $this->resetId         = null;
    }

    public function sendResetLink()
    {
        $emp = Employee::findOrFail($this->resetId);

        if ($emp->id === auth()->id()) {
            $this->cancelResetLink();

            session()->flash('message', 'Kendi hesabınız için bu ekrandan şifre sıfırlama yapamazsınız. Profil menüsünden "Şifre Değiştir" seçeneğini kullanın.');
            return;
        }

        if (!$emp->email) {
            session()->flash('message', 'Hata: Bu çalışanın e-posta adresi yok, şifre sıfırlama maili gönderilemedi.');
            $this->cancelResetLink();
            return;
        }

        $emp->password = null;
        $emp->save();

        $token = Str::random(60);
        DB::table('password_resets')->updateOrInsert(
            ['email' => $emp->email],
            ['token' => $token, 'created_at' => now()]
        );

        if (\Schema::hasTable('sessions')) {
            \DB::table('sessions')->where('user_id', $emp->id)->delete();
        }

        Mail::to($emp->email)->send(new EmployeePasswordReset($emp, $token));

        $this->cancelResetLink();

        session()->flash('message', $emp->first_name . ' ' . $emp->sur_name . ' için şifre sıfırlama linki gönderildi. Mevcut oturumlar kapatıldı.');
    }

    public function hasPassword($id): bool
    {
        $emp = Employee::find($id);

        return $emp && !empty($emp->password);
    }

    public function toggleActive($id)
    {
        $emp = Employee::findOrFail($id);

        $current = $emp->getRawOriginal('is_active');
        $emp->is_active = $current === 'active' ? 'inactive' : 'active';
        $emp->save();
    }

    // ══════════════════════════════════════
    // RENDER
    // ══════════════════════════════════════

    public function render()
    {
        $query = Employee::query();

        if ($this->search) {
            $query->searchByName($this->search);
        }

        if ($this->filterStatus !== '') {
            $query->where('is_active', $this->filterStatus);
        }

        if ($this->filterCompany) {
            $query->where('company_main_id', $this->filterCompany);
        }

        if ($this->filterDepartment) {
            $query->where('main_department_id', $this->filterDepartment);
        }

        $employees = $query->orderBy($this->sortField, $this->sortDirection)
            ->paginate($this->perPage);

        $totalEmployees    = Employee::count();
        $activeEmployees   = Employee::where('is_active', 'active')->count();
        $inactiveEmployees = Employee::where('is_active', 'inactive')->count();
        $newJoiners        = Employee::where('hired_on', '>=', now()->subMonth())->count();

        $jobTitles   = JobTitle::select('job_title_id', 'name', 'department_id')
            ->with('departmentRelation')
            ->where('is_active', 1)
            ->orderBy('name')
            ->get();

        $departments = Department::where('is_active', true)->orderBy('name')->get();

        return view('livewire.employee-manager', compact(
            'employees',
            'totalEmployees',
            'activeEmployees',
            'inactiveEmployees',
            'newJoiners',
            'jobTitles',
            'departments'
        ));
    }
}
