<?php

namespace App\Http\Controllers;

use App\Enums\AccountStatus;
use App\Http\Requests\StoreAccountRequest;
use App\Http\Requests\UpdateAccountRequest;
use App\Models\Account;
use App\Models\AccountScreenshot;
use App\Services\ActivityLogger;
use App\Services\ReferenceGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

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
        $category = $request->string('category', 'discord')->value() ?: 'discord';
        $data = $this->normalizePayload($request->validated(), $category);
        $screenshots = $request->file('screenshots', []);
        unset($data['screenshots']);
        $data['category'] = $category;

        $account = Account::query()->create([
            ...$data,
            'code' => $this->references->accountCode(),
            'status' => AccountStatus::Available,
        ]);

        $this->storeScreenshots($account, is_array($screenshots) ? $screenshots : [$screenshots]);
        $this->activity->log($request->user(), 'account.created', "Added account {$account->displayName()}", $account);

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
            'screenshots' => $account->screenshots()->orderBy('id')->get()->map(fn (AccountScreenshot $screenshot): array => [
                'id' => $screenshot->id,
                'name' => $screenshot->original_name,
                'url' => route('accounts.screenshots.show', [$account, $screenshot]),
                'download_url' => route('accounts.screenshots.download', [$account, $screenshot]),
            ])->all(),
            'screenshotsZipUrl' => $account->screenshots()->exists() ? route('accounts.screenshots.zip', $account) : null,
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
        $category = $request->string('category', $account->category ?? 'discord')->value() ?: ($account->category ?? 'discord');
        $screenshots = $request->file('screenshots', []);
        $data = $this->normalizePayload($request->validated(), $category);
        unset($data['screenshots']);
        $data['category'] = $category;

        // Empty password inputs on the edit form keep the stored credentials untouched.
        foreach (['email_password', 'discord_password', 'bind_email_password'] as $field) {
            if (($data[$field] ?? null) === null || $data[$field] === '') {
                unset($data[$field]);
            }
        }

        $account->update($data);

        $this->storeScreenshots($account, is_array($screenshots) ? $screenshots : [$screenshots]);
        $this->activity->log($request->user(), 'account.updated', "Updated account {$account->displayName()}", $account);

        return redirect()->route('accounts.show', $account)->with('success', 'Akun berhasil diperbarui.');
    }

    public function destroy(Request $request, Account $account): RedirectResponse
    {
        $this->authorize('delete', $account);

        if ($account->status === AccountStatus::Reserved) {
            return back()->with('error', 'Akun yang sedang direservasi tidak dapat dihapus.');
        }

        $username = $account->displayName();
        $paths = $account->screenshots()->pluck('path')->all();
        $account->delete();
        Storage::disk('local')->delete($paths);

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
            "Viewed credentials for account {$account->displayName()}",
            $account,
        );

        return response()->json([
            'email_password' => $account->email_password,
            'discord_password' => $account->discord_password,
            'bind_email_password' => $account->bind_email_password,
        ]);
    }

    public function screenshot(Account $account, AccountScreenshot $screenshot): StreamedResponse
    {
        $this->authorize('view', $account);
        abort_unless($screenshot->account_id === $account->id, 404);
        abort_unless(Storage::disk('local')->exists($screenshot->path), 404);

        return Storage::disk('local')->response($screenshot->path, $screenshot->original_name);
    }

    public function downloadScreenshot(Account $account, AccountScreenshot $screenshot): StreamedResponse
    {
        $this->authorize('view', $account);
        abort_unless($screenshot->account_id === $account->id, 404);
        abort_unless(Storage::disk('local')->exists($screenshot->path), 404);

        return Storage::disk('local')->download($screenshot->path, $screenshot->original_name);
    }

    public function downloadScreenshotsZip(Account $account): StreamedResponse
    {
        $this->authorize('view', $account);

        $screenshots = $account->screenshots()->orderBy('id')->get();
        abort_if($screenshots->isEmpty(), 404);

        $zipPath = tempnam(sys_get_temp_dir(), 'acc-');
        $zip = new ZipArchive;
        $zip->open($zipPath, ZipArchive::OVERWRITE);

        foreach ($screenshots as $index => $screenshot) {
            $contents = Storage::disk('local')->get($screenshot->path);

            if ($contents !== null) {
                $zip->addFromString(sprintf('%02d-%s', $index + 1, $screenshot->original_name), $contents);
            }
        }

        $zip->close();
        $filename = sprintf('%s-screenshots.zip', $account->code);

        return response()->streamDownload(function () use ($zipPath): void {
            readfile($zipPath);
            @unlink($zipPath);
        }, $filename, ['Content-Type' => 'application/zip']);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizePayload(array $data, string $category): array
    {
        if ($category !== 'free_fire') {
            return $data;
        }

        $active = ($data['bind_status'] ?? 'inactive') === 'active';
        $mode = $active ? ($data['bind_mode'] ?? null) : null;

        if (! $active) {
            $data['bind_email'] = null;
            $data['bind_email_password'] = null;
        } elseif ($mode === 'sepaket') {
            $data['bind_email'] = $data['email'] ?? null;
        }

        $data['bind_mode'] = $mode;

        return $data;
    }

    /**
     * @param  array<int, UploadedFile>  $files
     */
    private function storeScreenshots(Account $account, array $files): void
    {
        foreach ($files as $file) {
            if (! $file instanceof UploadedFile || ! $file->isValid()) {
                continue;
            }

            $path = $file->store("account-screenshots/{$account->id}", 'local');

            if ($path === false) {
                continue;
            }

            $account->screenshots()->create([
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Account $account): array
    {
        return [
            'id' => $account->id,
            'code' => $account->code,
            'category' => $account->category ?? 'discord',
            'discord_username' => $account->discord_username,
            'email' => $account->email,
            'bind_status' => $account->bind_status,
            'bind_mode' => $account->bind_mode,
            'bind_email' => $account->bind_email,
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
