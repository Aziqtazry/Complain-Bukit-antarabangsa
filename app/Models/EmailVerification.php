<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailVerification extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $keyType = 'string';

    protected $fillable = ['id', 'code_digest', 'attempts', 'expires_at', 'verified', 'submission_id'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'verified' => 'boolean'];
    }
}
