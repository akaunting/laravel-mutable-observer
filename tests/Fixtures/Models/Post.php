<?php

declare(strict_types=1);

namespace Akaunting\MutableObserver\Tests\Fixtures\Models;

use Akaunting\MutableObserver\Tests\Fixtures\Observers\PostObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

#[ObservedBy(PostObserver::class)]
class Post extends Model
{
    protected $table = 'posts';

    protected $guarded = [];
}
