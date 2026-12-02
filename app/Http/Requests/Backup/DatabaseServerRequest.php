<?php

namespace App\Http\Requests\Backup;

use App\Enums\DatabaseDriver;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DatabaseServerRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isUpdate = $this->route('database_server') !== null;

        return [
            'name' => ['required', 'string', 'max:100'],
            'driver' => ['required', Rule::enum(DatabaseDriver::class)],
            'host' => ['required', 'string', 'max:255'],
            'port' => ['required', 'integer', 'between:1,65535'],
            'username' => ['required', 'string', 'max:100'],
            'password' => [$isUpdate ? 'nullable' : 'required', 'string', 'max:255'],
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
            'host.required' => 'Enter the server address, for example 127.0.0.1 or db.example.com.',
            'port.between' => 'The port must be between 1 and 65535. MySQL and MariaDB use 3306 by default.',
            'password.required' => 'Enter the password for this database user.',
        ];
    }

    /**
     * The validated data, keeping the stored password when the field was left empty.
     *
     * @return array<string, mixed>
     */
    public function serverAttributes(): array
    {
        $attributes = $this->validated();

        if (blank($attributes['password'] ?? null)) {
            unset($attributes['password']);
        }

        return $attributes;
    }
}
