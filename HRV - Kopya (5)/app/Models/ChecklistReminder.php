<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $employee_id
 * @property string $type
 * @property int $missing_count
 * @property int|null $sent_by
 * @property \Illuminate\Support\Carbon $sent_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 *
 * @property-read \App\Models\Employee|null $employee
 * @property-read \App\Models\Employee|null $sender
 */
class ChecklistReminder extends Model
{
    protected $table = 'checklist_reminders';

    protected $fillable = [
        'employee_id', 'type', 'missing_count', 'sent_by', 'sent_at',
    ];

    protected $casts = [
        'sent_at'       => 'datetime',
        'missing_count' => 'integer',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id', 'id');
    }

    public function sender()
    {
        return $this->belongsTo(Employee::class, 'sent_by', 'id');
    }
}
