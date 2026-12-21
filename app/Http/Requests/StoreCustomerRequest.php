<?php

namespace App\Http\Requests;

use App\Enums\CustomerSource;
use App\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Customer::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:140'],
            'email' => ['nullable', 'string', 'email', 'max:255', 'unique:customers,email'],
            'phone' => ['nullable', 'string', 'max:32'],
            'discord_id' => ['nullable', 'string', 'max:32', 'unique:customers,discord_id'],
            'discord_username' => ['nullable', 'string', 'max:100'],
            'source' => ['nullable', Rule::enum(CustomerSource::class)],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
