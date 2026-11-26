<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $employee_id
 * @property int $checklist_item_id
 * @property bool $is_received
 * @property \Illuminate\Support\Carbon|null $received_date
 * @property string|null $note
 * @property int|null $checked_by
 * @property \Illuminate\Support\Carbon|null $checked_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 *
 * @property-read \App\Models\Employee|null $employee
 * @property-read \App\Models\ChecklistItem|null $checklistItem
 * @property-read \App\Models\Employee|null $checker
 */
class EmployeeChecklistItem extends Model
{
    protected $table = 'employee_checklist_items';

    protected $fillable = [
        'employee_id', 'checklist_item_id',
        'is_received', 'received_date', 'note',
        'checked_by', 'checked_at',
    ];

    protected $casts = [
        'is_received'   => 'boolean',
        'received_date' => 'date',
        'checked_at'    => 'datetime',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id', 'id');
    }

    public function checklistItem()
    {
        return $this->belongsTo(ChecklistItem::class, 'checklist_item_id', 'checklist_item_id');
    }

    public function checker()
    {
        return $this->belongsTo(Employee::class, 'checked_by', 'id');
    }
}
