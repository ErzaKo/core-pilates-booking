<?php

namespace App\Http\Requests\Concerns;

use App\Rules\ValidPhone;
use App\Support\PhoneNumber;
use Illuminate\Support\Str;

/**
 * Shared name/surname/phone validation for the public booking forms.
 */
trait ValidatesClientDetails
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'first_name' => Str::squish((string) $this->input('first_name')),
            'last_name' => Str::squish((string) $this->input('last_name')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function clientRules(): array
    {
        // Letters (including ë, ç), spaces, apostrophes and hyphens.
        $name = ['required', 'string', 'min:2', 'max:50', "regex:/^[\pL\s'\-]+$/u"];

        return [
            'first_name' => $name,
            'last_name' => $name,
            'phone' => ['required', 'string', 'max:25', new ValidPhone],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => 'Ju lutem plotësoni :attribute.',
            'min' => ':attribute duhet të ketë të paktën :min shkronja.',
            'max' => ':attribute është shumë i gjatë.',
            'regex' => ':attribute duhet të përmbajë vetëm shkronja.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'first_name' => 'emrin',
            'last_name' => 'mbiemrin',
            'phone' => 'numrin e telefonit',
            'time_slot_id' => 'klasën',
            'date' => 'datën',
        ];
    }

    /**
     * @return array{first_name: string, last_name: string, phone: string}
     */
    public function clientData(): array
    {
        return [
            'first_name' => $this->validated('first_name'),
            'last_name' => $this->validated('last_name'),
            'phone' => PhoneNumber::normalize($this->validated('phone')),
        ];
    }
}
