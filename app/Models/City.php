<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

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

    public function neighbors(): array
    {
        $otherCities = self::whereKeyNot($this->id);
        return [
            (clone $otherCities)->where('id', '<', $this->id)->orderByDesc('id')->first()
                ?? (clone $otherCities)->orderByDesc('id')->first(),
            (clone $otherCities)->where('id', '>', $this->id)->orderBy('id')->first()
                ?? $otherCities->orderBy('id')->first(),
        ];
    }

    public static function textKey(string $text): string
    {
        return mb_convert_case(trim(preg_replace('/\s+/u', ' ', $text) ?? $text), MB_CASE_FOLD, 'UTF-8');
    }

    public static function nameIsTaken(string $name, ?City $city = null): bool
    {
        $key = self::textKey($name);
        if ($city && $key === self::textKey($city->name)) {
            return false;
        }

        return self::withTrashed()->where('name_key', $key)->exists()
            || self::withTrashed()->whereNull('name_key')->pluck('name')
                ->contains(fn (string $savedName) => self::textKey($savedName) === $key);
    }

    public function saveDetails(array $data): void
    {
        try {
            $this->fill($data)->saveOrFail();
        } catch (UniqueConstraintViolationException $error) {
            if (! str_contains($error->getMessage(), 'cities.name_key')) {
                throw $error;
            }

            throw ValidationException::withMessages(['name' => __('validation.custom.name.unique')]);
        }
    }

    protected function name(): Attribute
    {
        return Attribute::make(set: function (string $value) {
            $name = trim($value);
            $key = self::textKey($name);
            $originalName = $this->getRawOriginal('name');

            // Смена регистра сохраняет ключ текущей записи, включая старые совпадения.
            if ($originalName !== null && self::textKey($originalName) === $key) {
                return ['name' => $name];
            }

            return ['name' => $name, 'name_key' => $key];
        });
    }

    protected function displayedDate(): Attribute
    {
        return Attribute::make(get: fn () => $this->created_at?->format('d.m.Y'));
    }
}
