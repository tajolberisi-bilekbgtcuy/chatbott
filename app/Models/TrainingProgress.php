<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TrainingProgress extends Model
{
    use HasFactory;

    protected $table = 'training_progress';

    protected $fillable = [
        'employee_id',
        'current_module_id',
        'current_step',
        'score',
        'best_score',
        'attempt_count',
        'status',
        'started_at',
        'completed_at',
        'certificate_path',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function module()
    {
        return $this->belongsTo(Module::class , 'current_module_id');
    }
}
