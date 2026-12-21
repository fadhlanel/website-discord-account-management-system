<?php

namespace App\Services;

use App\Enums\CustomerSource;
use App\Models\Customer;

class CustomerResolver
{
    /**
     * Find or create a customer from a Discord or WhatsApp identity.
     *
     * @param  array{name?: string|null, email?: string|null, phone?: string|null, discord_id?: string|null, discord_username?: string|null, source?: string|null}  $identity
     */
    public function resolve(array $identity): Customer
    {
        $customer = $this->find($identity);

        if ($customer !== null) {
            $customer->fill($this->missingFields($customer, $identity));
            $customer->save();

            return $customer;
        }

        $source = isset($identity['source'])
            ? CustomerSource::from($identity['source'])
            : $this->inferSource($identity);

        return Customer::query()->create([
            'name' => $identity['name'] ?? $identity['discord_username'] ?? $identity['phone'] ?? 'Pelanggan',
            'email' => $identity['email'] ?? null,
            'phone' => $identity['phone'] ?? null,
            'discord_id' => $identity['discord_id'] ?? null,
            'discord_username' => $identity['discord_username'] ?? null,
            'source' => $source,
        ]);
    }

    /**
     * @param  array<string, mixed>  $identity
     */
    private function find(array $identity): ?Customer
    {
        foreach (['discord_id', 'discord_username', 'phone'] as $field) {
            if (! empty($identity[$field])) {
                $customer = Customer::query()->where($field, $identity[$field])->first();

                if ($customer !== null) {
                    return $customer;
                }
            }
        }

        return null;
    }

    /**
     * Only backfill values that are currently empty so bot data never overwrites manual edits.
     *
     * @param  array<string, mixed>  $identity
     * @return array<string, mixed>
     */
    private function missingFields(Customer $customer, array $identity): array
    {
        $updates = [];

        foreach (['name', 'email', 'phone', 'discord_id', 'discord_username'] as $field) {
            if (! empty($identity[$field]) && empty($customer->{$field})) {
                $updates[$field] = $identity[$field];
            }
        }

        return $updates;
    }

    /**
     * @param  array<string, mixed>  $identity
     */
    private function inferSource(array $identity): CustomerSource
    {
        if (! empty($identity['discord_id']) || ! empty($identity['discord_username'])) {
            return CustomerSource::Discord;
        }

        if (! empty($identity['phone'])) {
            return CustomerSource::Whatsapp;
        }

        return CustomerSource::Manual;
    }
}
