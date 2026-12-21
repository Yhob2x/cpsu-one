<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoginLog extends Model
{
    /** @var list<string> */
    protected $fillable = ['user_id', 'email', 'event', 'ip_address', 'user_agent'];

    public const UPDATED_AT = null;
}
