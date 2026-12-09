<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FaceTemplate extends Model
{
    use HasFactory;

    protected $table = 'face_templates';

    protected $fillable = [
        'user_id',
        'face_encoding',
        'algorithm_version',
        'registered_by',
        'consent_at',
        'registered_at',
        'status',
    ];

    protected $hidden = [
        'face_encoding',
    ];

    protected function casts(): array
    {
        return [
            'face_encoding' => 'array',
            'consent_at' => 'datetime',
            'registered_at' => 'datetime',
            'status' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by');
    }
}
