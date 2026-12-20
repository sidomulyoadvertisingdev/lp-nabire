<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = ['name', 'details'];

    protected function casts(): array
    {
        return ['details' => 'array'];
    }
}
