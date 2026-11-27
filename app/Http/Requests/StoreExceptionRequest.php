<?php

namespace App\Http\Requests;

use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExceptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(User::ROLE_ADMIN, User::ROLE_OPERATOR) ?? false;
    }

    public function rules(): array
    {
        return [
            'exception_type' => ['required', 'string', Rule::in(ShipmentException::TYPES)],
            'severity' => ['required', 'string', Rule::in(ShipmentException::SEVERITIES)],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
            'detected_at' => ['nullable', 'date'],
            'location_name' => ['nullable', 'string', 'max:255'],
            'estimated_arrival' => ['nullable', 'date'],
        ];
    }
}
