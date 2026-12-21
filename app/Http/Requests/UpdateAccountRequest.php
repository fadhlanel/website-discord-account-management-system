<?php

namespace App\Http\Requests;

use App\Models\Account;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Account $account */
        $account = $this->route('account');

        return $this->user()?->can('update', $account) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Account $account */
        $account = $this->route('account');

        return [
            'discord_username' => ['required', 'string', 'max:100', Rule::unique('accounts', 'discord_username')->ignore($account->id)],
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
