<?php

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', User::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => mb_strtolower(trim((string) $this->input('email')))]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...self::profileRules(),
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
        ];
    }

    /** Reglas comunes a crear y editar. */
    public static function profileRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'role' => ['required', Rule::enum(Role::class)],
            'attends_patients' => ['boolean'],
            'agenda_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ];
    }

    public function attributes(): array
    {
        return self::sharedAttributes();
    }

    public static function sharedAttributes(): array
    {
        return [
            'phone' => 'el teléfono',
            'role' => 'el rol',
            'attends_patients' => 'atiende pacientes',
            'agenda_color' => 'el color de agenda',
        ];
    }
}
