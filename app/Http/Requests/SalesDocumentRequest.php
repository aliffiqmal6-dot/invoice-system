<?php

namespace App\Http\Requests;

use App\Support\Money;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates a quotation or invoice draft. Amounts arrive as text ("1,250.50") and are parsed
 * exactly; totals are never accepted from the browser.
 */
class SalesDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // controllers authorise through SalesDocumentPolicy
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $companyId = $this->user()->company_id;
        $money = function (string $attribute, mixed $value, Closure $fail) {
            if (! Money::isValid($value)) {
                $fail(__('The :attribute must be an amount such as 1250.00.'));
            }
        };
        $isInvoice = $this->routeIs('invoices.*');

        $rules = [
            'customer_id' => ['nullable', 'required_without:new_customer.name', 'integer', Rule::exists('customers', 'id')->where('company_id', $companyId)->where('is_active', true)],
            // A customer typed in (e.g. from a pasted booking form) is created together with the draft.
            'new_customer' => ['nullable', 'array'],
            'new_customer.name' => ['nullable', 'string', 'max:255'],
            'new_customer.phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+\-() ]+$/'],
            'new_customer.email' => ['nullable', 'email', 'max:255'],
            'new_customer.type' => ['nullable', Rule::in(['company', 'person'])],
            'new_customer.contact_person' => ['nullable', 'string', 'max:255'],
            'new_customer.address_line1' => ['nullable', 'string', 'max:255'],
            'new_customer.address_line2' => ['nullable', 'string', 'max:255'],
            'new_customer.postcode' => ['nullable', 'string', 'max:10', 'regex:/^[0-9]+$/'],
            'new_customer.city' => ['nullable', 'string', 'max:100'],
            'new_customer.state' => ['nullable', 'string', 'max:100'],
            // Required when revising an issued document.
            'revision_reason' => [$this->routeIs('*.revise.update') ? 'required' : 'nullable', 'string', 'min:3', 'max:500'],
            'issue_date' => ['nullable', 'date'],
            'event_date' => ['nullable', 'date'],
            'event_time' => ['nullable', 'string', 'max:40'],
            'venue' => ['nullable', 'string', 'max:255'],
            'duration' => ['nullable', 'string', 'max:40'],
            'booking_reference' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'terms' => ['nullable', 'string', 'max:5000'],
            'discount_type' => ['required', Rule::in(['none', 'percent', 'amount'])],
            'discount_value' => ['nullable', 'required_unless:discount_type,none', $money, function (string $attribute, mixed $value, Closure $fail) {
                if ($this->input('discount_type') === 'percent' && Money::isValid($value) && Money::parse((string) $value) > 10000) {
                    $fail(__('The discount percentage cannot be more than 100.'));
                }
            }],
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.product_id' => ['nullable', 'integer', Rule::exists('products', 'id')->where('company_id', $companyId)],
            'items.*.description' => ['required', 'string', 'max:500'],
            'items.*.details' => ['nullable', 'string', 'max:2000'],
            'items.*.quantity' => ['required', 'regex:/^\d{1,6}(\.\d{1,3})?$/', 'not_regex:/^0+(\.0+)?$/'],
            'items.*.unit' => ['nullable', 'string', 'max:20'],
            'items.*.unit_price' => ['required', $money],
        ];

        if ($isInvoice) {
            $rules += [
                'due_date' => ['nullable', 'date', 'after_or_equal:issue_date'],
                'installments' => ['nullable', 'array', 'max:12'],
                'installments.*.label' => ['required', 'string', 'max:100'],
                'installments.*.due_date' => ['nullable', 'date'],
                'installments.*.amount' => ['required', $money, 'not_regex:/^0+(\.0+)?$/'],
            ];
        } else {
            $rules['valid_until'] = ['nullable', 'date', 'after_or_equal:issue_date'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.required' => __('Add at least one item.'),
            'items.min' => __('Add at least one item.'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'items.*.description' => __('description'),
            'items.*.quantity' => __('quantity'),
            'items.*.unit_price' => __('unit price'),
            'installments.*.label' => __('label'),
            'installments.*.amount' => __('amount'),
        ];
    }
}
