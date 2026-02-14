<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TrainingProgress extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'current_module_id',
        'current_step',
        'score',
        'status',
        'started_at',
        'completed_at',
    ];
}
