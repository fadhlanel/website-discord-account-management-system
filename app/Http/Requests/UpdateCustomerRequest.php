<?php

namespace App\Http\Requests;

use App\Enums\CustomerSource;
use App\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Customer $customer */
        $customer = $this->route('customer');

        return $this->user()?->can('update', $customer) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Customer $customer */
        $customer = $this->route('customer');

        return [
            'name' => ['required', 'string', 'max:140'],
            'email' => ['nullable', 'string', 'email', 'max:255', Rule::unique('customers', 'email')->ignore($customer->id)],
            'phone' => ['nullable', 'string', 'max:32'],
            'discord_id' => ['nullable', 'string', 'max:32', Rule::unique('customers', 'discord_id')->ignore($customer->id)],
            'discord_username' => ['nullable', 'string', 'max:100'],
            'source' => ['nullable', Rule::enum(CustomerSource::class)],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
