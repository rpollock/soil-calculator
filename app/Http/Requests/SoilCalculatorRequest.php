<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SoilCalculatorRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'length' => ['required', 'numeric', 'gt:0'],
            'width'  => ['required', 'numeric', 'gt:0'],
            'depth'  => ['required', 'numeric', 'gt:0'],
            'soil_type' => ['required', 'in:intensive,extensive'],
            'unit' => ['required', 'in:meters,feet,inches'],
            'optimise_by' => ['nullable', 'in:wastage,cost'],
        ];
    }

    public function messages()
    {
        return [
            'length.required' => 'Please enter a length.',
            'width.required'  => 'Please enter a width.',
            'depth.required'  => 'Please enter a depth.',
            'soil_type.in'    => 'Soil type must be "intensive" or "extensive".',
            'unit.in'         => 'Unit must be meters, feet, or inches.',
            'optimise_by.in'  => 'Optimise by must be "wastage" or "cost".',
        ];
    }

    protected function prepareForValidation()
    {
        $this->merge([
            'soil_type' => strtolower($this->input('soil_type')),
            'unit' => strtolower($this->input('unit') ?? 'meters'),
            'optimise_by' => $this->input('optimise_by') ?? 'wastage',
        ]);
    }
}
