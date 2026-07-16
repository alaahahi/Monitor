<?php

namespace App\Http\Requests\Hub;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreHubSystemRequest extends FormRequest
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
            'project_key' => ['required', 'string', 'max:80'],
            'instance_label' => ['nullable', 'string', 'max:80'],
            'name' => ['required', 'string', 'max:120'],
            'base_url' => ['required', 'url', 'max:255'],
            'enabled' => ['sometimes', 'boolean'],
            'poll_interval_sec' => ['nullable', 'integer', 'min:10', 'max:3600'],
            'timeout_sec' => ['nullable', 'integer', 'min:3', 'max:120'],
            'tags' => ['nullable', 'string', 'max:255'],
            'color' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'slug' => ['nullable', 'string', 'max:120', 'unique:hub_systems,slug'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'enabled' => $this->boolean('enabled'),
            'base_url' => rtrim((string) $this->input('base_url'), '/'),
        ]);
    }
}
