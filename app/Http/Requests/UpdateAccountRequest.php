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
        $isFreeFire = $this->string('category', $account->category ?? 'discord')->value() === 'free_fire';
        $active = $this->string('bind_status')->value() === 'active';

        return [
            'category' => ['nullable', Rule::in(['discord', 'free_fire'])],
            'discord_username' => $isFreeFire
                ? ['prohibited']
                : ['required', 'string', 'max:100', Rule::unique('accounts', 'discord_username')->ignore($account->id)],
            'email' => $isFreeFire
                ? ['required', 'string', 'email', 'max:255']
                : ['nullable', 'string', 'email', 'max:255'],
            'email_password' => ['nullable', 'string', 'max:2000'],
            'discord_password' => $isFreeFire ? ['prohibited'] : ['nullable', 'string', 'max:2000'],
            'bind_status' => $isFreeFire ? ['required', Rule::in(['active', 'inactive'])] : ['prohibited'],
            'bind_mode' => $isFreeFire && $active ? ['required', Rule::in(['sepaket', 'tidak_sepaket'])] : ['nullable'],
            'bind_email' => $isFreeFire && $active && $this->string('bind_mode')->value() === 'tidak_sepaket' ? ['required', 'string', 'email', 'max:255'] : ['nullable', 'string', 'email', 'max:255'],
            'bind_email_password' => ['nullable', 'string', 'max:2000'],
            'account_type' => ['required', 'string', 'max:40'],
            'account_created_at' => ['nullable', 'date', 'before_or_equal:today'],
            'price' => ['required', 'numeric', 'min:0', 'max:999999999999'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'screenshots' => ['nullable', 'array', 'max:12'],
            'screenshots.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}
