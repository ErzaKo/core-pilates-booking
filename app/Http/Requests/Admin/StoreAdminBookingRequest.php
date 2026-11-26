<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\ValidatesClientDetails;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A single session added by the studio (e.g. the client called).
 */
class StoreAdminBookingRequest extends FormRequest
{
    use ValidatesClientDetails;

    public function authorize(): bool
    {
        return $this->user() !== null;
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
