<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_admin ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'business_name' => ['required', 'string', 'max:160'],
            'business_email' => ['nullable', 'string', 'email', 'max:255'],
            'business_phone' => ['nullable', 'string', 'max:32'],
            'business_address' => ['nullable', 'string', 'max:500'],
            'currency_code' => ['required', 'string', 'max:10'],
            'currency_symbol' => ['required', 'string', 'max:8'],
            'timezone' => ['required', 'timezone:all'],
            'date_format' => ['required', 'string', 'in:d M Y,Y-m-d,d/m/Y'],
            'notify_new_order' => ['boolean'],
            'notify_payment_verified' => ['boolean'],
            'notify_new_ticket' => ['boolean'],
        ];
    }
}
