<?php

namespace App\Http\Requests;

use App\Models\City;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class SaveCityRequest extends FormRequest
{
    public const NAME_MAX = 100;
    public const SUMMARY_MAX = 240;
    public const DESCRIPTION_MAX = 5000;
    public const IMAGE_MAX_KB = 5120;
    public const IMAGE_MAX_EDGE = 4096;

    public function authorize(): bool
    {
        $city = $this->route('city');

        return $city ? Gate::allows('manage-city', $city) : Gate::allows('create-city');
    }

    public function rules(): array
    {
        $city = $this->route('city');

        return [
            'name' => self::nameRules($city),
            'summary' => ['required', 'string', 'max:'.self::SUMMARY_MAX],
            'description' => ['required', 'string', 'max:'.self::DESCRIPTION_MAX],
            'image' => [$city ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp',
                'max:'.self::IMAGE_MAX_KB,
                'dimensions:max_width='.self::IMAGE_MAX_EDGE.',max_height='.self::IMAGE_MAX_EDGE],
        ];
    }

    public static function nameRules(?City $city = null): array
    {
        return [
            'bail', 'required', 'string', 'max:'.self::NAME_MAX,
            function (string $attribute, string $value, \Closure $fail) use ($city): void {
                if (City::nameIsTaken($value, $city)) {
                    $fail('validation.custom.name.unique')->translate();
                }
            },
        ];
    }
}
