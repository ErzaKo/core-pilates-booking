<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesClientDetails;
use Illuminate\Foundation\Http\FormRequest;

class StoreBookingRequest extends FormRequest
{
    use ValidatesClientDetails;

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
            'time_slot_id' => ['required', 'integer', 'exists:time_slots,id'],
            'date' => ['required', 'date_format:Y-m-d'],
            ...$this->clientRules(),
        ];
    }
}
