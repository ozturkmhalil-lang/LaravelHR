<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $checklist_item_id
 * @property int|null $checklist_list_id
 * @property string $type
 * @property string $name
 * @property string $code
 * @property string|null $description
 * @property bool $is_required
 * @property int $sort_order
 * @property bool $is_active
 * @property int $version
 * @property \Illuminate\Support\Carbon|null $activated_at
 * @property \Illuminate\Support\Carbon|null $deactivated_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 *
 * @property-read \App\Models\ChecklistList|null $checklistList
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Models\EmployeeChecklistItem[] $employeeItems
 */
class ChecklistItem extends Model
{
    use SoftDeletes;

    protected $table = 'checklist_items';
    protected $primaryKey = 'checklist_item_id';
    public $incrementing = true;

    protected $fillable = [
        'checklist_list_id', 'type', 'name', 'code', 'description', 'is_required', 'sort_order',
        'created_by', 'updated_by', 'deleted_by',
        'activated_at', 'deactivated_at',
        'version', 'is_active',
    ];

    protected $casts = [
        'is_active'      => 'boolean',
        'is_required'    => 'boolean',
        'sort_order'     => 'integer',
        'version'        => 'integer',
        'activated_at'   => 'datetime',
        'deactivated_at' => 'datetime',
    ];

    // ── İlişkiler ──

    public function checklistList()
    {
        return $this->belongsTo(ChecklistList::class, 'checklist_list_id', 'id');
    }

    public function employeeItems()
    {
        return $this->hasMany(EmployeeChecklistItem::class, 'checklist_item_id', 'checklist_item_id');
    }

    public function creator() { return $this->belongsTo(Employee::class, 'created_by', 'id'); }
    public function updater() { return $this->belongsTo(Employee::class, 'updated_by', 'id'); }
}
