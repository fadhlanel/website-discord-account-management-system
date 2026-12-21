<?php

namespace App\Http\Requests;

use App\Models\Account;
use Illuminate\Foundation\Http\FormRequest;

class StoreAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Account::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'discord_username' => ['required', 'string', 'max:100', 'unique:accounts,discord_username'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'email_password' => ['nullable', 'string', 'max:2000'],
            'discord_password' => ['nullable', 'string', 'max:2000'],
            'account_type' => ['required', 'string', 'max:40'],
            'account_created_at' => ['nullable', 'date', 'before_or_equal:today'],
            'price' => ['required', 'numeric', 'min:0', 'max:999999999999'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
