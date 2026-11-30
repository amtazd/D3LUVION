<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserAccess extends Model
{
    protected $table = 'USER_ACCESS';
    protected $primaryKey = 'USER_ID';
    public $incrementing = false; // Karena primary key bertipe uuid
    protected $keyType = 'string';
    public $timestamps = false;   // Karena tidak ada created_at & updated_at

    protected $fillable = [
        'USER_ID',
        'USERNAME',
        'USER_PASSWORD',
        'USER_ROLE',
    ];

    protected $hidden = [
        'USER_PASSWORD',
    ];
}