<?php

namespace App\Http\Requests\Hub;

use Illuminate\Foundation\Http\FormRequest;

class UpdateHubLicenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'hub_system_id' => ['required', 'exists:hub_systems,id'],
            'customer_name' => ['required', 'string', 'max:150'],
            'license_key' => ['nullable', 'string', 'max:190'],
            'plan' => ['nullable', 'string', 'max:80'],
            'starts_at' => ['nullable', 'date'],
            'renews_at' => ['required', 'date'],
            'remind_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'domain' => ['nullable', 'string', 'max:190', 'regex:/^[A-Za-z0-9.\-]+$/'],
            'fingerprint' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'in:trial,standard,premium'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
