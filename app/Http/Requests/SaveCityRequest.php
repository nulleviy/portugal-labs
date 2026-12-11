<?php

namespace App\Http\Requests;

use App\Models\City;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class SaveCityRequest extends FormRequest
{
    public const NAME_MAX = 100;
    public const NAME_MIN = 2;
    public const SUMMARY_MAX = 240;
    public const SUMMARY_MIN = 20;
    public const DESCRIPTION_MAX = 5000;
    public const DESCRIPTION_MIN = 50;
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

        return self::textRules($city) + [
            'image' => [$city ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp',
                'max:'.self::IMAGE_MAX_KB,
                'dimensions:max_width='.self::IMAGE_MAX_EDGE.',max_height='.self::IMAGE_MAX_EDGE],
        ];
    }

    public static function textRules(?City $city = null): array
    {
        return [
            'name' => [
                'bail', 'required', 'string', 'min:'.self::NAME_MIN, 'max:'.self::NAME_MAX,
                'regex:/^\p{L}[\p{L}\p{M}]*(?:(?: +|[\-’\'])\p{L}[\p{L}\p{M}]*)*$/uD',
                function (string $attribute, string $value, \Closure $fail) use ($city): void {
                    if (City::nameIsTaken($value, $city)) {
                        $fail('validation.custom.name.unique')->translate();
                    }
                },
            ],
            'summary' => self::descriptionRules(self::SUMMARY_MIN, self::SUMMARY_MAX, $city),
            'description' => self::descriptionRules(self::DESCRIPTION_MIN, self::DESCRIPTION_MAX, $city),
        ];
    }

    private static function descriptionRules(int $min, int $max, ?City $city): array
    {
        return [
            'bail', 'required', 'string', 'min:'.$min, 'max:'.$max, 'regex:/^\p{L}/u', 'regex:/\p{L}{2}/u',
            function (string $attribute, string $value, \Closure $fail) use ($city): void {
                $key = City::textKey($value);
                if ($city && $key === City::textKey($city->{$attribute})) {
                    return;
                }

                foreach (City::query()->select($attribute)->cursor() as $existing) {
                    if (City::textKey($existing->{$attribute}) === $key) {
                        $fail('validation.custom.'.$attribute.'.unique')->translate();
                        return;
                    }
                }
            },
        ];
    }
}
