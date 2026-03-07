<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ModuleFeedback extends Model
{
    protected $fillable = [
        'employee_id',
        'module_id',
        'rating',
        'comment',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function module()
    {
        return $this->belongsTo(Module::class);
    }
}
