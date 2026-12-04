<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SubDepartment extends Model
{
    use SoftDeletes;

    protected $table = 'sub_departments';
    protected $primaryKey = 'sub_department_id';
    public $incrementing = true;

    protected $fillable = [
        'department_id', 'name', 'code', 'description',
        'created_by', 'updated_by', 'deleted_by',
        'activated_at', 'deactivated_at',
        'version',
        'is_active',
    ];

    protected $casts = [
        'is_active'      => 'boolean',
        'version'        => 'integer',
        'activated_at'   => 'datetime',
        'deactivated_at' => 'datetime',
    ];

    // Bağlı olduğu ana departman
    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id', 'department_id');
    }

    // Bu alt departmandaki çalışanlar (sub_department_id alt departman ADINI tutuyor)
    public function employees()
    {
        return $this->hasMany(Employee::class, 'sub_department_id', 'name');
    }

    public function creator() { return $this->belongsTo(Employee::class, 'created_by', 'id'); }
    public function updater() { return $this->belongsTo(Employee::class, 'updated_by', 'id'); }
    public function deleter() { return $this->belongsTo(Employee::class, 'deleted_by', 'id'); }
}
