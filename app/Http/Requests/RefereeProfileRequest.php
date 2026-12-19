<?php

namespace App\Http\Requests;

use App\Models\RefereeProfile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Register / edit a referee profile.
 */
class RefereeProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'match_fee' => $this->input('match_fee') === '' ? null : $this->input('match_fee'),
            'telegram_handle' => ltrim(trim((string) $this->input('telegram_handle')), '@') ?: null,
        ]);
    }

    public function rules(): array
    {
        return [
            'fam_class' => ['required', Rule::in(RefereeProfile::CLASSES)],
            'certificate' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
            'coverage_state' => ['required', Rule::in(RefereeProfile::STATES)],
            'coverage_district' => ['required', 'string', 'max:100'],
            'match_fee' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'whatsapp_number' => ['required', 'string', 'regex:/^\+?[0-9][0-9\s\-]{7,19}$/'],
            'telegram_handle' => ['nullable', 'string', 'regex:/^[A-Za-z0-9_]{5,32}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'fam_class.in' => 'Choose your FAM certification class (or Uncertified).',
            'certificate.mimes' => 'The certificate must be a JPG, PNG or PDF file.',
            'certificate.max' => 'The certificate must be 2 MB or smaller.',
            'coverage_state.in' => 'Choose the state you cover.',
            'whatsapp_number.required' => 'A WhatsApp number is needed so teams can coordinate with you after you accept.',
            'whatsapp_number.regex' => 'Enter a valid phone number, e.g. 012-345 6789.',
            'telegram_handle.regex' => 'A Telegram username has 5-32 letters, numbers or underscores.',
        ];
    }
}
