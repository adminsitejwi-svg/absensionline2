<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FaceTemplate extends Model
{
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

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function registeredBy()
    {
        return $this->belongsTo(User::class, 'registered_by');
    }
}
