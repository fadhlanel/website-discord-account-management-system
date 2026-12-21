<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Order;
use App\Models\SupportTicket;
use App\Models\Transaction;
use Illuminate\Support\Str;

class ReferenceGenerator
{
    public function accountCode(): string
    {
        return $this->unique('ACC', Account::query(), 'code');
    }

    public function orderNumber(): string
    {
        return $this->unique('ORD', Order::query(), 'order_number');
    }

    public function transactionReference(): string
    {
        return $this->unique('TXN', Transaction::query(), 'reference');
    }

    public function ticketNumber(): string
    {
        return $this->unique('TKT', SupportTicket::query(), 'ticket_number');
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<*>  $query
     */
    private function unique(string $prefix, $query, string $column): string
    {
        do {
            $candidate = sprintf('%s-%s-%s', $prefix, now()->format('Ymd'), strtoupper(Str::random(5)));
        } while ($query->clone()->where($column, $candidate)->exists());

        return $candidate;
    }
}
