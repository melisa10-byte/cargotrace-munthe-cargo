<?php

namespace App\Http\Requests;

use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(User::ROLE_ADMIN, User::ROLE_OPERATOR) ?? false;
    }

    public function rules(): array
    {
        return [
            'reference_number' => ['nullable', 'string', 'max:60'],
            'customer_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('users', 'id')->where(fn ($q) => $q->where('role', User::ROLE_CUSTOMER)),
            ],
            'carrier_id' => ['sometimes', 'required', 'integer', 'exists:carriers,id'],
            'origin_location_id' => ['sometimes', 'required', 'integer', 'exists:locations,id'],
            'destination_location_id' => ['sometimes', 'required', 'integer', 'exists:locations,id', 'different:origin_location_id'],
            'cargo_type' => ['sometimes', 'required', 'string', 'max:100'],
            'weight' => ['sometimes', 'required', 'numeric', 'min:0.01'],
            'volume' => ['nullable', 'numeric', 'min:0'],
            'expected_departure' => ['sometimes', 'required', 'date'],
            'expected_arrival' => ['sometimes', 'required', 'date', 'after_or_equal:expected_departure'],
            'estimated_arrival' => ['nullable', 'date'],
            'current_status' => ['sometimes', 'required', 'string', Rule::in(Shipment::STATUSES)],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['nullable', 'array'],
            'items.*.item_name' => ['required_with:items', 'string', 'max:255'],
            'items.*.sku' => ['nullable', 'string', 'max:60'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1'],
            'items.*.unit' => ['nullable', 'string', 'max:30'],
            'items.*.weight' => ['nullable', 'numeric', 'min:0'],
            'items.*.volume' => ['nullable', 'numeric', 'min:0'],
            'items.*.description' => ['nullable', 'string', 'max:500'],
        ];
    }
}
