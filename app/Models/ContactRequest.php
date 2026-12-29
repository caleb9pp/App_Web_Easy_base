<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactRequest extends Model
{
    protected $fillable = [
        'name',
        'school_name',
        'email',
        'phone',
        'students_range',
        'message',
        'status',
    ];
}
