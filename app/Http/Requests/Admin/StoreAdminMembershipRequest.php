<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\ValidatesClientDetails;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A monthly package added by the studio, with a chosen start date and
 * optionally already paid (cash at the desk).
 */
class StoreAdminMembershipRequest extends FormRequest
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
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'paid' => ['boolean'],
            ...$this->clientRules(),
        ];
    }
}
