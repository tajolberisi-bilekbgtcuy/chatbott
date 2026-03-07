<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Module extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'department',
        'description',
        'order_priority',
        'pdf_file',
        'youtube_url',
        'deadline',
    ];

    /**
     * Relasi: Module punya banyak Question
     */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }

    /**
     * Relasi: Module punya banyak isi konten (materi teks)
     */
    public function contents(): HasMany
    {
        return $this->hasMany(ModuleContent::class);
    }

    /**
     * Relasi: Module punya feedbacks
     */
    public function feedbacks(): HasMany
    {
        return $this->hasMany(ModuleFeedback::class);
    }
}
