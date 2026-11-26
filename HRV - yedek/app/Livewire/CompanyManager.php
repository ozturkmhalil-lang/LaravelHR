<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\Company;
use Livewire\WithPagination;

class CompanyManager extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    // Filtre & arama
    public $search = '';
    public $statusFilter = '';
    public $sortField = 'company_id';
    public $sortDirection = 'desc';

    // Modal kontrolü
    public $modalOpen = false;
    public $editMode = false;

    // Form alanları
    public $company_id;
    public $company_name;
    public $email;
    public $website;
    public $phone;
    public $adress;
    public $currency = 'TRY';
    public $language = 'tr';
    public $is_active = true;

    // Silme onayı modalı
    public $confirmingDelete = false;
    public $deleteId;

    protected function rules()
    {
        $emailUnique = 'required|email|unique:companies,email';
        if ($this->editMode && $this->company_id) {
            $emailUnique = 'required|email|unique:companies,email,' . $this->company_id . ',company_id';
        }

        return [
            'company_name' => 'required|string|min:2|max:255',
            'email'        => $emailUnique,
            'website'      => 'nullable|url|max:255',
            'phone'        => 'nullable|string|max:50',
            'adress'       => 'nullable|string|max:500',
            'currency'     => 'required|string|in:TRY,USD,EUR,GBP',
            'language'     => 'required|string|in:tr,en,de,fr,es',
            'is_active'    => 'boolean',
        ];
    }

    protected $messages = [
        'company_name.required' => 'Şirket adı zorunludur.',
        'company_name.min'      => 'Şirket adı en az 2 karakter olmalıdır.',
        'email.required'        => 'E-posta zorunludur.',
        'email.email'           => 'Geçerli bir e-posta giriniz.',
        'email.unique'          => 'Bu e-posta zaten kayıtlı.',
        'website.url'           => 'Geçerli bir web sitesi adresi giriniz.',
        'currency.in'           => 'Geçersiz para birimi.',
        'language.in'           => 'Geçersiz dil.',
    ];

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingStatusFilter()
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
        $this->resetPage();
    }

    public function openModal()
    {
        $this->resetForm();
        $this->editMode = false;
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
            'email',
            'website',
            'phone',
            'adress',
            'currency',
            'language',
            'is_active',
        ]);
        $this->currency  = 'TRY';
        $this->language  = 'tr';
        $this->is_active = true;
    }

    public function store()
    {
        $validated = $this->validate();

        $validated['is_active'] = $validated['is_active'] ? 'active' : 'inactive';

        Company::create($validated);
        $this->closeModal();
        session()->flash('message', 'Şirket başarıyla oluşturuldu.');
    }

    public function edit($id)
    {
        $company = Company::findOrFail($id);

        $this->company_id   = $company->company_id;
        $this->company_name = $company->company_name;
        $this->email        = $company->email;
        $this->website      = $company->website;
        $this->phone        = $company->phone;
        $this->adress       = $company->adress;
        $this->currency     = $company->currency;
        $this->language     = $company->language;
        $this->is_active    = ($company->getRawOriginal('is_active') === 'active');

        $this->editMode  = true;
        $this->modalOpen = true;
    }

    public function update()
    {
        $validated = $this->validate();

        $validated['is_active'] = $validated['is_active'] ? 'active' : 'inactive';

        $company = Company::findOrFail($this->company_id);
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
        $this->editMode = false;
        $this->deleteId         = null;
    }

    public function toggleActive($id)
    {
        $company = Company::findOrFail($id);
        $current = $company->getRawOriginal('is_active');
        $company->is_active = ($current === 'active') ? 'inactive' : 'active';
        $company->save();
    }


    public function setStatusFilter($status)
    {
        $this->statusFilter = $status;
    }

    public function setSortBy($sort)
    {
        $this->sortBy = $sort;
    }

    public function render()
    {
        $query = Company::query();

        if (!empty($this->search)) {
            $query->where(function ($q) {
                $q->where('company_name', 'like', '%' . $this->search . '%')
                ->orWhere('email', 'like', '%' . $this->search . '%');
            });
        }

        if ($this->statusFilter === 'active') {
            $query->where('is_active', 'active');
        } elseif ($this->statusFilter === 'inactive') {
            $query->where('is_active', 'inactive');
        }

        $query->orderBy($this->sortField, $this->sortDirection);

        $companies = $query->paginate(10);

        // İstatistikleri her render'da hesapla
        $totalCompanies = Company::count();
        $activeCompanies = Company::where('is_active', 'active')->count();
        $inactiveCompanies = Company::where('is_active', 'inactive')->count();

        return view('livewire.company-manager', compact(
            'companies',
            'totalCompanies',
            'activeCompanies',
            'inactiveCompanies'
        ));
    }


}
