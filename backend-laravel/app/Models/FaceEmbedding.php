<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FaceEmbedding extends Model
{
    use HasFactory;

    protected $table = 'face_embeddings';

    protected $fillable = [
        'student_id',
        'photo_path',
        'embedding',
    ];

    protected $casts = [
        'embedding' => 'array',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }
}
