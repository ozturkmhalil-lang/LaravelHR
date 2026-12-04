<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Company;
use Livewire\WithFileUploads;
use PhpParser\Builder\Trait_;

class CompanyManager extends Component
{
    use WithPagination;
    use WithFileUploads;

    // Filtre & arama
    public $search = '';
    public $perPage = 10;
    protected $paginationTheme = 'bootstrap';

    // Sıralama
    public $sortField = 'company_id';
    public $sortDirection = 'desc';

    // Modal kontrolü
    public $modalOpen = false;
    public $editMode = false;

    // Form alanları
    public $company_id;
    public $company_name;
    public $brand_name;
    public $company_code;
    public $tax_number;
    public $tax_office;
    public $trade_registry_number;
    public $legal_form = 'limited';
    public $email;
    public $website;
    public $phone;
    public $address;
    public $city;
    public $country;
    public $parent_company_id;
    public $description;
    public $currency = 'TRY';
    public $language = 'tr';
    public $is_active = true;

    // Silme onayı modalı
    public $confirmingDelete = false;
    public $deleteId;
    public $logo;
    public $logoFile;

    // Üst şirket listesi (dropdown için)
    public $parentCompanies = [];

    protected function rules()
    {
        $emailUnique = 'required|email|unique:companies,email';
        if ($this->editMode && $this->company_id) {
            $emailUnique = 'required|email|unique:companies,email,' . $this->company_id . ',company_id';
        }

        $companyCodeUnique = 'nullable|string|max:50|unique:companies,company_code';
        if ($this->editMode && $this->company_id) {
            $companyCodeUnique = 'nullable|string|max:50|unique:companies,company_code,' . $this->company_id . ',company_id';
        }

        $taxNumberUnique = 'nullable|string|max:50|unique:companies,tax_number';
        if ($this->editMode && $this->company_id) {
            $taxNumberUnique = 'nullable|string|max:50|unique:companies,tax_number,' . $this->company_id . ',company_id';
        }

        return [
            'company_name'            => 'required|string|min:2|max:255',
            'brand_name'              => 'nullable|string|max:255',
            'company_code'            => $companyCodeUnique,
            'tax_number'              => $taxNumberUnique,
            'tax_office'              => 'nullable|string|max:150',
            'trade_registry_number'   => 'nullable|string|max:50',
            'legal_form'              => 'required|in:limited,joint,sole,other',
            'email'                   => $emailUnique,
            'website'                 => 'nullable|url|max:255',
            'phone'                   => 'nullable|string|max:50',
            'address'                 => 'nullable|string|max:500',
            'city'                    => 'nullable|string|max:100',
            'country'                 => 'nullable|string|max:100',
            'parent_company_id'       => 'nullable|exists:companies,company_id',
            'description'             => 'nullable|string|max:2000',
            'currency'                => 'required|string|in:TRY,USD,EUR,GBP',
            'language'                => 'required|string|in:tr,en,de,fr,es',
            'is_active'               => 'boolean',
            'logo'                    => 'nullable|string|max:255',
            'logoFile'                => 'nullable|image|max:4096',
        ];
    }

    protected $messages = [
        'company_name.required'   => 'Şirket adı zorunludur.',
        'company_name.min'        => 'Şirket adı en az 2 karakter olmalıdır.',
        'email.required'          => 'E-posta zorunludur.',
        'email.email'             => 'Geçerli bir e-posta giriniz.',
        'email.unique'            => 'Bu e-posta zaten kayıtlı.',
        'company_code.unique'     => 'Bu şirket kodu zaten kayıtlı.',
        'tax_number.unique'       => 'Bu vergi numarası zaten kayıtlı.',
        'website.url'             => 'Geçerli bir web sitesi adresi giriniz.',
        'currency.in'             => 'Geçersiz para birimi.',
        'language.in'             => 'Geçersiz dil.',
        'legal_form.in'           => 'Geçersiz şirket türü.',
        'parent_company_id.exists' => 'Seçilen üst şirket bulunamadı.',
    ];

    public function updatingSearch()
    {
        $this->resetPage();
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

    public function openModal()
    {
        $this->resetForm();
        $this->editMode = false;
        $this->loadParentCompanies();
        $this->modalOpen = true;
    }

    public function closeModal()
    {
        $this->modalOpen = false;
        $this->resetForm();
        $this->resetValidation();
    }

    public function resetForm()
    {
        $this->reset([
            'company_id',
            'company_name',
            'brand_name',
            'company_code',
            'tax_number',
            'tax_office',
            'trade_registry_number',
            'legal_form',
            'email',
            'website',
            'phone',
            'address',
            'city',
            'country',
            'parent_company_id',
            'logo',
            'description',
            'currency',
            'language',
            'is_active',
        ]);
        $this->legal_form = 'limited';
        $this->currency   = 'TRY';
        $this->language   = 'tr';
        $this->is_active  = true;
    }

    protected function loadParentCompanies()
    {
        $query = Company::select('company_id', 'company_name');

        if ($this->editMode && $this->company_id) {
            $query->where('company_id', '!=', $this->company_id);
        }

        $this->parentCompanies = $query->orderBy('company_name')->get();
    }

    public function store()
    {
        $validated = $this->validate();

        // is_active: boolean → ENUM string
        $validated['is_active'] = $validated['is_active'] ? 'active' : 'inactive';

        // parent_company_id: null boş string gelirse null yap
        if (empty($validated['parent_company_id'])) {
            $validated['parent_company_id'] = null;
        }

        Company::create($validated);

        $this->closeModal();

        session()->flash('message', 'Şirket başarıyla oluşturuldu.');
    }

    public function edit($id)
    {
        $company = Company::findOrFail($id);

        $this->company_id             = $company->company_id;
        $this->company_name           = $company->company_name;
        $this->brand_name             = $company->brand_name;
        $this->company_code           = $company->company_code;
        $this->tax_number             = $company->tax_number;
        $this->tax_office             = $company->tax_office;
        $this->trade_registry_number  = $company->trade_registry_number;
        $this->legal_form             = $company->legal_form ?? 'limited';
        $this->email                  = $company->email;
        $this->website                = $company->website;
        $this->phone                  = $company->phone;
        $this->address                = $company->address;
        $this->city                   = $company->city;
        $this->country                = $company->country;
        $this->parent_company_id      = $company->parent_company_id;
        $this->logo                   = $company->logo;
        $this->description            = $company->description;
        $this->currency               = $company->currency;
        $this->language               = $company->language;
        $this->is_active              = $company->getRawOriginal('is_active') === 'active';

        $this->editMode = true;
        $this->loadParentCompanies();
        $this->modalOpen = true;
    }

    public function update()
    {
        $validated = $this->validate();

        $company = Company::findOrFail($this->company_id);

        // is_active: boolean → ENUM string
        $validated['is_active'] = $validated['is_active'] ? 'active' : 'inactive';

        // parent_company_id: boş string → null
        if (empty($validated['parent_company_id'])) {
            $validated['parent_company_id'] = null;
        }

        $company->update($validated);

        $this->closeModal();

        session()->flash('message', 'Şirket başarıyla güncellendi.');
    }

    public function confirmDelete($id)
    {
        $this->deleteId         = $id;
        $this->confirmingDelete = true;
    }

    public function delete()
    {
        Company::findOrFail($this->deleteId)->delete();

        $this->confirmingDelete = false;
        $this->deleteId         = null;

        session()->flash('message', 'Şirket silindi.');
    }

    public function cancelDelete()
    {
        $this->confirmingDelete = false;
        $this->deleteId         = null;
    }

    public function toggleActive($id)
    {
        $company = Company::findOrFail($id);

        // Raw ENUM değerini oku, tersine çevir
        $current = $company->getRawOriginal('is_active');
        $company->is_active = $current === 'active' ? 'inactive' : 'active';
        $company->save();
    }

    public function render()
    {
        $companies = Company::where('company_name', 'like', '%' . $this->search . '%')
            ->orWhere('email', 'like', '%' . $this->search . '%')
            ->orWhere('company_code', 'like', '%' . $this->search . '%')
            ->orWhere('tax_number', 'like', '%' . $this->search . '%')
            ->orderBy($this->sortField, $this->sortDirection)
            ->paginate($this->perPage);

        $totalCompanies    = Company::count();
        $activeCompanies   = Company::where('is_active', 'active')->count();
        $inactiveCompanies = Company::where('is_active', 'inactive')->count();

        return view('livewire.company-manager', compact(
            'companies',
            'totalCompanies',
            'activeCompanies',
            'inactiveCompanies'
        ));
    }

    public function updatedLogoFile()
        {
            $this->validate([
                'logoFile' => 'image|max:4096',
            ], [
                'logoFile.image' => 'Lütfen bir resim dosyası yükleyin.',
                'logoFile.max'   => 'Dosya boyutu 4 MB\'dan küçük olmalıdır.',
            ]);

            $path = $this->logoFile->store('logos', 'public');
            $this->logo = $path;
            $this->logoFile = null;
        }

}
