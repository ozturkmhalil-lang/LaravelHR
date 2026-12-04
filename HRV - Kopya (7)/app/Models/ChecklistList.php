<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $name
 * @property string $code
 * @property string|null $description
 * @property string $icon
 * @property int $sort_order
 * @property bool $is_active
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 *
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Models\ChecklistItem[] $items
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Models\ChecklistItem[] $itemsByType
 */
class ChecklistList extends Model
{
    use SoftDeletes;

    protected $table = 'checklist_lists';

    protected $fillable = [
        'name', 'code', 'description', 'icon', 'sort_order', 'is_active',
    ];

    protected $casts = [
        'is_active'  => 'boolean',
        'sort_order' => 'integer',
    ];

    public function items()
    {
        return $this->hasMany(ChecklistItem::class, 'checklist_list_id', 'id')
            ->orderBy('sort_order');
    }

    /**
     * Kalemler type (kod) üzerinden bağlı
     */
    public function itemsByType()
    {
        return $this->hasMany(ChecklistItem::class, 'type', 'code')
            ->orderBy('sort_order');
    }

}
