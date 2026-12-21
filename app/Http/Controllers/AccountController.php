<?php

namespace App\Http\Controllers;

use App\Enums\AccountStatus;
use App\Http\Requests\StoreAccountRequest;
use App\Http\Requests\UpdateAccountRequest;
use App\Models\Account;
use App\Services\ActivityLogger;
use App\Services\ReferenceGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    public function __construct(
        private readonly ActivityLogger $activity,
        private readonly ReferenceGenerator $references,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Account::class);

        $search = $request->string('search')->trim()->value();
        $status = $request->string('status')->value();
        $type = $request->string('type')->value();
        $sort = $request->string('sort', 'latest')->value();

        $accounts = Account::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('code', 'like', "%{$search}%")
                        ->orWhere('discord_username', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('account_type', 'like', "%{$search}%");
                });
            })
            ->when(in_array($status, ['available', 'reserved', 'sold'], true), fn ($query) => $query->where('status', $status))
            ->when($type !== '', fn ($query) => $query->where('account_type', $type))
            ->when($sort === 'price_asc', fn ($query) => $query->orderBy('price'))
            ->when($sort === 'price_desc', fn ($query) => $query->orderByDesc('price'))
            ->when($sort === 'oldest', fn ($query) => $query->orderBy('account_created_at'))
            ->when(! in_array($sort, ['price_asc', 'price_desc', 'oldest'], true), fn ($query) => $query->latest())
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Account $account): array => $this->present($account));

        return Inertia::render('Accounts/Index', [
            'accounts' => $accounts,
            'types' => Account::query()->distinct()->orderBy('account_type')->pluck('account_type'),
            'filters' => [
                'search' => $search,
                'status' => $status,
                'type' => $type,
                'sort' => $sort,
            ],
            'counts' => [
                'total' => Account::query()->count(),
                'available' => Account::query()->where('status', AccountStatus::Available->value)->count(),
                'reserved' => Account::query()->where('status', AccountStatus::Reserved->value)->count(),
                'sold' => Account::query()->where('status', AccountStatus::Sold->value)->count(),
            ],
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Account::class);

        return Inertia::render('Accounts/Create');
    }

    public function store(StoreAccountRequest $request): RedirectResponse
    {
        $account = Account::query()->create([
            ...$request->validated(),
            'code' => $this->references->accountCode(),
            'status' => AccountStatus::Available,
        ]);

        $this->activity->log($request->user(), 'account.created', "Added account {$account->discord_username}", $account);

        return redirect()->route('accounts.show', $account)->with('success', 'Akun berhasil ditambahkan.');
    }

    public function show(Account $account): Response
    {
        $this->authorize('view', $account);

        $recentOrderItems = $account->orderItems()
            ->with('order:id,order_number,customer_id,status')
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn ($item): array => [
                'id' => $item->id,
                'order_id' => $item->order_id,
                'order_number' => $item->order?->order_number,
                'unit_price' => (float) $item->unit_price,
                'line_total' => (float) $item->line_total,
                'created_at' => $item->created_at?->toIso8601String(),
            ])
            ->all();

        return Inertia::render('Accounts/Show', [
            'account' => $this->present($account),
            'recentOrderItems' => $recentOrderItems,
            'stats' => [
                'ordersCount' => $account->orderItems()->count(),
                'revenue' => (float) $account->orderItems()->sum('line_total'),
            ],
        ]);
    }

    public function edit(Account $account): Response
    {
        $this->authorize('update', $account);

        return Inertia::render('Accounts/Edit', [
            'account' => $this->present($account),
        ]);
    }

    public function update(UpdateAccountRequest $request, Account $account): RedirectResponse
    {
        $data = $request->validated();

        // Empty password inputs on the edit form keep the stored credentials untouched.
        if (($data['email_password'] ?? null) === null) {
            unset($data['email_password']);
        }

        if (($data['discord_password'] ?? null) === null) {
            unset($data['discord_password']);
        }

        $account->update($data);

        $this->activity->log($request->user(), 'account.updated', "Updated account {$account->discord_username}", $account);

        return redirect()->route('accounts.show', $account)->with('success', 'Akun berhasil diperbarui.');
    }

    public function destroy(Request $request, Account $account): RedirectResponse
    {
        $this->authorize('delete', $account);

        if ($account->status === AccountStatus::Reserved) {
            return back()->with('error', 'Akun yang sedang direservasi tidak dapat dihapus.');
        }

        $username = $account->discord_username;
        $account->delete();

        $this->activity->log($request->user(), 'account.deleted', "Deleted account {$username}");

        return redirect()->route('accounts.index')->with('success', 'Akun berhasil dihapus.');
    }

    /**
     * Reveal stored credentials; every reveal is written to the activity log.
     */
    public function credentials(Request $request, Account $account): JsonResponse
    {
        $this->authorize('revealCredentials', $account);

        $this->activity->log(
            $request->user(),
            'account.credentials_viewed',
            "Viewed credentials for account {$account->discord_username}",
            $account,
        );

        return response()->json([
            'email_password' => $account->email_password,
            'discord_password' => $account->discord_password,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Account $account): array
    {
        return [
            'id' => $account->id,
            'code' => $account->code,
            'discord_username' => $account->discord_username,
            'email' => $account->email,
            'account_type' => $account->account_type,
            'account_created_at' => $account->account_created_at?->toDateString(),
            'account_age' => $account->ageLabel(),
            'price' => (float) $account->price,
            'status' => $account->status->value,
            'notes' => $account->notes,
            'created_at' => $account->created_at?->toIso8601String(),
            'updated_at' => $account->updated_at?->toIso8601String(),
        ];
    }
}
