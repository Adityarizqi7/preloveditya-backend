<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth('sanctum')->check();;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'province_name' => 'required|exists:provinces,name',
            'regency_name' => 'required|exists:regencies,name',
            'district_name' => 'required|exists:districts,name',
            'village_name' => 'required|exists:villages,name',
            'is_default' => 'nullable|boolean',
            'address_id' => 'nullable',

            'name' => 'required|string',
            'phone' => 'required|string',
            'full_address' => 'required|string',
            'postal_code' => 'nullable|string',
            'timezone' => 'nullable|timezone',
            'receiver_name' => 'nullable|string'
        ];
    }
}
