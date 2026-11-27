<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class City extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'summary', 'description', 'image_path'];

    protected function name(): Attribute
    {
        return Attribute::make(set: fn (string $value) => trim($value));
    }

    protected function displayedDate(): Attribute
    {
        return Attribute::make(get: fn () => $this->created_at?->format('d.m.Y'));
    }
}
