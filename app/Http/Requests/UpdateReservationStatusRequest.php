<?php

namespace App\Http\Requests;

use App\Enums\ReservationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateReservationStatusRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => [
                'required',
                Rule::in([
                    ReservationStatus::Approved->value,
                    ReservationStatus::Rejected->value,
                ]),
            ],
            'rejection_reason' => [
                'nullable',
                'string',
                'max:1000',
                'required_if:status,'.ReservationStatus::Rejected->value,
            ],
        ];
    }
}
