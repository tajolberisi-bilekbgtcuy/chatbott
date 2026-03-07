<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'employee_id_number',
        'whatsapp_no',
        'department',
        'profile_picture',
    ];

    public function trainingProgresses()
    {
        return $this->hasMany(TrainingProgress::class);
    }

    public function setWhatsappNoAttribute($value)
    {
        // Remove all non-numeric characters
        $cleanNumber = preg_replace('/[^0-9]/', '', $value);

        if (str_starts_with($cleanNumber, '0')) {
            $cleanNumber = '62' . substr($cleanNumber, 1);
        } elseif (str_starts_with($cleanNumber, '62')) {
            // Already starts with 62, do nothing
        }

        $this->attributes['whatsapp_no'] = $cleanNumber;
    }

    protected static function boot()
    {
        parent::boot();

        static::deleting(function ($employee) {
            // Delete all associated quiz logs to prevent constraint violation
            $employee->quizLogs()->delete();
            // Delete all associated training progress to prevent constraint violation
            $employee->trainingProgresses()->delete();
        });
    }
}
