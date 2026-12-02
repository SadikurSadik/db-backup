<?php

namespace App\Http\Requests\Backup;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class BackupDestinationRequest extends FormRequest
{
    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'use_path_style_endpoint' => $this->boolean('use_path_style_endpoint'),
            'path_prefix' => filled($this->input('path_prefix'))
                ? trim((string) $this->input('path_prefix'), ' /')
                : null,
            'endpoint' => rtrim((string) $this->input('endpoint'), '/'),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isUpdate = $this->route('backup_destination') !== null;

        return [
            'name' => ['required', 'string', 'max:100'],
            'endpoint' => ['required', 'url:https,http', 'max:255'],
            'region' => ['required', 'string', 'max:50'],
            'bucket' => ['required', 'string', 'min:3', 'max:63', 'regex:/^[a-z0-9][a-z0-9.\-]+[a-z0-9]$/'],
            'access_key' => [$isUpdate ? 'nullable' : 'required', 'string', 'max:255'],
            'secret_key' => [$isUpdate ? 'nullable' : 'required', 'string', 'max:255'],
            'path_prefix' => ['nullable', 'string', 'max:200', 'regex:/^(?!.*\.\.)[A-Za-z0-9._\-\/]+$/'],
            'use_path_style_endpoint' => ['boolean'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'endpoint.url' => 'Enter the full endpoint URL, for example https://ams3.digitaloceanspaces.com.',
            'bucket.regex' => 'Bucket names use lowercase letters, numbers, dots and hyphens only.',
            'path_prefix.regex' => 'The folder may contain letters, numbers, dots, hyphens, underscores and slashes.',
            'access_key.required' => 'Enter the access key from your storage provider.',
            'secret_key.required' => 'Enter the secret key from your storage provider.',
        ];
    }

    /**
     * The validated data, keeping stored keys when their fields were left empty.
     *
     * @return array<string, mixed>
     */
    public function destinationAttributes(): array
    {
        $attributes = $this->validated();

        foreach (['access_key', 'secret_key'] as $secret) {
            if (blank($attributes[$secret] ?? null)) {
                unset($attributes[$secret]);
            }
        }

        return $attributes;
    }
}
