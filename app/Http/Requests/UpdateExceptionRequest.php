<?php

namespace App\Http\Requests;

use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateExceptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(User::ROLE_ADMIN, User::ROLE_OPERATOR) ?? false;
    }

    public function rules(): array
    {
        return [
            'status' => ['sometimes', 'required', 'string', Rule::in(ShipmentException::STATUSES)],
            'severity' => ['sometimes', 'required', 'string', Rule::in(ShipmentException::SEVERITIES)],
            'resolution_notes' => ['nullable', 'string', 'max:2000'],
            'resolved_at' => ['nullable', 'date'],
        ];
    }
}
