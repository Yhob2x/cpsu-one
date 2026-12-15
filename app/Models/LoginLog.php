<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'email', 'event', 'ip_address', 'user_agent'])]
class LoginLog extends Model
{
    public const UPDATED_AT = null;
}
