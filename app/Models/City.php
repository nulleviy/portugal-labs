<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class City extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'summary', 'description', 'image_path'];

    protected static function booted(): void
    {
        static::creating(function (City $city) {
            Gate::authorize('create-city');
            $city->user_id = Auth::id();
        });

        static::updating(function (City $city) {
            Gate::authorize('manage-city', $city);
            abort_if($city->isDirty('user_id'), 403);
        });

        static::deleting(function (City $city) {
            Gate::authorize('manage-city', $city);
        });

        static::restoring(function () {
            Gate::authorize('moderate-cities');
        });

        static::forceDeleting(function () {
            Gate::authorize('moderate-cities');
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    protected function name(): Attribute
    {
        return Attribute::make(set: fn (string $value) => trim($value));
    }

    protected function displayedDate(): Attribute
    {
        return Attribute::make(get: fn () => $this->created_at?->format('d.m.Y'));
    }
}
