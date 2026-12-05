<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ComplaintUpdate extends Model
{
    protected $fillable = ['status', 'user_id'];

    public const UPDATED_AT = null;
}
