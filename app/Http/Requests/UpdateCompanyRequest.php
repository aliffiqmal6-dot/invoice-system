<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->user()->company);
    }

    protected function prepareForValidation(): void
    {
        $trimmed = [];
        foreach (['ssm_registration_no', 'tin', 'sst_registration_no', 'bank_account_no', 'email'] as $field) {
            if (is_string($this->input($field))) {
                $trimmed[$field] = trim($this->input($field));
            }
        }
        $this->merge($trimmed);
    }

    /**
     * Identifier formats are only checked for safe characters and length. Official formats
     * (SSM, TIN, SST) will be validated against verified sources before tax features go live.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $identifier = ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9\-\/ ]+$/'];

        return [
            'legal_name' => ['required', 'string', 'max:255'],
            'trading_name' => ['nullable', 'string', 'max:255'],
            'ssm_registration_no' => $identifier,
            'tin' => $identifier,
            'sst_registration_no' => $identifier,
            'address_line1' => ['nullable', 'string', 'max:255'],
            'address_line2' => ['nullable', 'string', 'max:255'],
            'postcode' => ['nullable', 'string', 'max:10', 'regex:/^[0-9]+$/'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+\-() ]+$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'website' => ['nullable', 'url:https,http', 'max:255'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account_name' => ['nullable', 'string', 'max:255'],
            'bank_account_no' => ['nullable', 'string', 'max:40', 'regex:/^[0-9\- ]+$/'],
            'default_locale' => ['required', Rule::in(array_keys(config('kotakflash.locales')))],
            'fiscal_year_start_month' => ['required', 'integer', 'between:1,12'],
            'default_payment_terms_days' => ['required', 'integer', 'between:0,365'],
            'quotation_terms' => ['nullable', 'string', 'max:5000'],
            'invoice_terms' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
