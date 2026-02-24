<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Module;

class Question extends Model
{
    protected $fillable = [
        'module_id',
        'question_text',
        'explanation',
        'option_a',
        'option_b',
        'option_c',
        'option_d',
        'correct_answer',
        'points',
    ];

    /**
     * Relasi ke Module
     */
    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }
}