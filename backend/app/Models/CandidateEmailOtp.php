<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CandidateEmailOtp extends Model
{
    protected $fillable = [
        'email',
        'code_hash',
        'payload',
        'attempts',
        'expires_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'expires_at' => 'datetime',
    ];
}
