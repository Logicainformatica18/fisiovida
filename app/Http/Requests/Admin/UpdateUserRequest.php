<?php

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->targetUser());
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => mb_strtolower(trim((string) $this->input('email')))]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...StoreUserRequest::profileRules(),
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->targetUser())],
        ];
    }

    /** No quitarse a sí mismo el rol de admin ni dejar la clínica sin administrador. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $target = $this->targetUser();
                $losesAdmin = $target->isAdmin() && $this->input('role') !== Role::Admin->value;

                if (! $losesAdmin) {
                    return;
                }

                if ($this->user()->is($target)) {
                    $validator->errors()->add('role', 'No puedes quitarte a ti mismo el rol de administrador.');
                } elseif ($target->isLastActiveAdmin()) {
                    $validator->errors()->add('role', 'Debe quedar al menos un administrador activo.');
                }
            },
        ];
    }

    public function attributes(): array
    {
        return StoreUserRequest::sharedAttributes();
    }

    private function targetUser(): User
    {
        return $this->route('user');
    }
}
