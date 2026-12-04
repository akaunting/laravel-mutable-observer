<?php

declare(strict_types=1);

namespace Akaunting\MutableObserver\Tests\Fixtures\Models;

use Illuminate\Database\Eloquent\Model;

class User extends Model
{
    protected $table = 'users';

    protected $guarded = [];
}
