<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Customer;
use App\Models\Order;
use App\Models\SupportTicket;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SearchController extends Controller
{
    public function index(Request $request): Response
    {
        $query = trim($request->string('q')->value());

        if ($query === '') {
            return Inertia::render('Search/Index', [
                'query' => '',
                'results' => ['accounts' => [], 'customers' => [], 'orders' => [], 'tickets' => []],
            ]);
        }

        $like = "%{$query}%";

        return Inertia::render('Search/Index', [
            'query' => $query,
            'results' => [
                'accounts' => Account::query()
                    ->where(fn ($q) => $q->where('discord_username', 'like', $like)->orWhere('code', 'like', $like)->orWhere('email', 'like', $like)->orWhere('account_type', 'like', $like))
                    ->limit(5)
                    ->get(['id', 'code', 'category', 'discord_username', 'email', 'account_type', 'price'])
                    ->map(fn (Account $account): array => [
                        'id' => $account->id,
                        'title' => $account->displayName(),
                        'subtitle' => $account->code.' • '.$account->account_type,
                        'meta' => 'Rp'.number_format((float) $account->price, 0, ',', '.'),
                    ])
                    ->all(),
                'customers' => Customer::query()
                    ->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('discord_username', 'like', $like)->orWhere('phone', 'like', $like)->orWhere('discord_id', 'like', $like))
                    ->limit(5)
                    ->get(['id', 'name', 'email'])
                    ->map(fn (Customer $customer): array => [
                        'id' => $customer->id,
                        'title' => $customer->name,
                        'subtitle' => $customer->email,
                    ])
                    ->all(),
                'orders' => Order::query()
                    ->with('customer:id,name')
                    ->where(function ($q) use ($like): void {
                        $q->where('order_number', 'like', $like)
                            ->orWhereHas('customer', fn ($q) => $q->where('name', 'like', $like));
                    })
                    ->limit(5)
                    ->get(['id', 'order_number', 'customer_id', 'total'])
                    ->map(fn (Order $order): array => [
                        'id' => $order->id,
                        'title' => $order->order_number,
                        'subtitle' => $order->customer?->name,
                        'meta' => 'Rp'.number_format((float) $order->total, 0, ',', '.'),
                    ])
                    ->all(),
                'tickets' => SupportTicket::query()
                    ->where(fn ($q) => $q->where('ticket_number', 'like', $like)->orWhere('subject', 'like', $like))
                    ->limit(5)
                    ->get(['id', 'ticket_number', 'subject'])
                    ->map(fn (SupportTicket $ticket): array => [
                        'id' => $ticket->id,
                        'title' => $ticket->ticket_number,
                        'subtitle' => $ticket->subject,
                    ])
                    ->all(),
            ],
        ]);
    }
}
