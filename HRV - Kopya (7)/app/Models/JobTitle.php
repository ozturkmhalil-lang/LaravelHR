<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JobTitle extends Model
{
    protected $table = 'job_titles';

    protected $primaryKey = 'job_title_id';

    public $incrementing = true;

    protected $fillable = [
        'name', 'code', 'department_id', 'cadre_level', 'org_order',
        'first_manager_id', 'hierarchical_manager_id', 'deputy_id',
        'team_size', 'budget_responsibility', 'decision_level',
        'job_description', 'main_duties', 'authorities',
        'education_level', 'experience_years', 'foreign_language',
        'job_requirements', 'certificates',
        'core_competencies', 'technical_competencies',
        'leadership_competencies', 'digital_competencies',
        'internal_relations', 'external_relations',
        'work_type', 'working_hours', 'travel_requirement',
        'location', 'emergency_role',
        'salary_band', 'performance_criteria', 'backup_plan',
        'career_path', 'promotion_criteria',
        'training_requirement', 'orientation_period',
        'isg_responsibility', 'confidentiality_level', 'ethical_rules',
        'created_by', 'updated_by', 'deleted_by',
        'activated_at', 'deactivated_at',
        'last_change_reason', 'version',
        'is_active',
    ];

    public function departmentRelation()
        {
            return $this->belongsTo(Department::class, 'department_id', 'department_id');
        }

    protected $casts = [
        'is_active'        => 'boolean',
        'team_size'        => 'integer',
        'org_order'        => 'integer',
        'experience_years' => 'integer',
        'version'          => 'integer',
        'activated_at'     => 'datetime',
        'deactivated_at'   => 'datetime',
    ];

    protected $dates = ['deleted_at'];

    public function firstManager()
    {
        return $this->belongsTo(Employee::class, 'first_manager_id', 'id');
    }

    public function hierarchicalManager()
    {
        return $this->belongsTo(Employee::class, 'hierarchical_manager_id', 'id');
    }

    public function deputy()
    {
        return $this->belongsTo(Employee::class, 'deputy_id', 'id');
    }

    public function employees()
    {
        return $this->hasMany(Employee::class, 'job_title_id', 'job_title_id');
    }

    public function creator()
    {
        return $this->belongsTo(Employee::class, 'created_by', 'id');
    }

    public function updater()
    {
        return $this->belongsTo(Employee::class, 'updated_by', 'id');
    }

    public function deleter()
    {
        return $this->belongsTo(Employee::class, 'deleted_by', 'id');
    }
}
