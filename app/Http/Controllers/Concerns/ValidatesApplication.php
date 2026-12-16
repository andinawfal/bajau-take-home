<?php

namespace App\Http\Controllers\Concerns;

use App\Enums\DocumentType;
use App\Enums\HousingCondition;
use App\Models\Application;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

trait ValidatesApplication
{
    /**
     * @return array<string, mixed>
     */
    protected function applicationRules(?Application $application = null): array
    {
        return [
            'nisn' => [
                'required',
                'digits:10',
                Rule::unique('applications', 'nisn')->ignore($application?->id),
            ],
            'class_name' => ['required', 'string', 'max:30'],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'address' => ['required', 'string', 'max:500'],
            'phone_number' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{8,20}$/'],
            'parent_name' => ['required', 'string', 'max:120'],
            'parent_occupation' => ['required', 'string', 'max:100'],
            'monthly_income' => ['required', 'integer', 'min:0', 'max:100000000'],
            'dependents_count' => ['required', 'integer', 'min:0', 'max:20'],
            'housing_condition' => ['required', Rule::enum(HousingCondition::class)],
            'distance_km' => ['required', 'numeric', 'min:0', 'max:100'],
            'report_average' => ['required', 'numeric', 'min:0', 'max:100'],
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    protected function applicationAttributes(array $validated): array
    {
        return Arr::only($validated, [
            'nisn',
            'class_name',
            'date_of_birth',
            'address',
            'phone_number',
            'parent_name',
            'parent_occupation',
            'monthly_income',
            'dependents_count',
            'housing_condition',
            'distance_km',
            'report_average',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function documentRules(bool $required): array
    {
        $rules = [];
        $baseRules = array_merge(
            $required ? ['required'] : ['nullable'],
            [
                'file',
                'mimes:'.implode(',', config('scoring.uploads.mimes', ['pdf', 'jpg', 'jpeg', 'png'])),
                'max:'.(int) config('scoring.uploads.max_kb', 2048),
            ],
        );

        foreach (DocumentType::cases() as $type) {
            $rules["documents.{$type->value}"] = $baseRules;
        }

        return $rules;
    }
}
