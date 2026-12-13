<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'guestName' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            'contact' => ['required', 'string', 'max:30'],
            'roomType' => ['required', 'in:Standard,Deluxe,Suite'],
            'checkIn' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'checkOut' => ['required', 'date_format:Y-m-d', 'after:checkIn'],
            'guests' => ['required', 'integer', 'min:1', 'max:20'],
        ];
    }
}
