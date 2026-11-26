<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    use HasFactory;

    protected $table = 'companies';

    protected $primaryKey = 'company_id';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = true;

    protected $fillable = [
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
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /*
     | is_active ENUM('active','inactive') — Model'de cast YOK.
     | Livewire'da manuel 'active'/'inactive' çevrimi yapılır.
     | Raw ENUM değeri getRawOriginal('is_active') ile okunur.
     */

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'parent_company_id', 'company_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Company::class, 'parent_company_id', 'company_id');
    }
}
