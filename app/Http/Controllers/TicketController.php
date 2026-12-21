<?php

namespace App\Http\Controllers;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Http\Requests\StoreTicketRequest;
use App\Http\Requests\TicketReplyRequest;
use App\Http\Requests\UpdateTicketRequest;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Order;
use App\Models\SupportTicket;
use App\Models\TicketMessage;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\ReferenceGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class TicketController extends Controller
{
    public function __construct(
        private readonly ActivityLogger $activity,
        private readonly ReferenceGenerator $references,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', SupportTicket::class);

        $search = $request->string('search')->trim()->value();
        $status = $request->string('status')->value();
        $priority = $request->string('priority')->value();

        $tickets = SupportTicket::query()
            ->with(['customer:id,name,email', 'assignee:id,name'])
            ->withCount('messages')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('ticket_number', 'like', "%{$search}%")
                        ->orWhere('subject', 'like', "%{$search}%")
                        ->orWhereHas('customer', fn ($query) => $query->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($priority !== '', fn ($query) => $query->where('priority', $priority))
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(fn (SupportTicket $ticket): array => [
                'id' => $ticket->id,
                'ticket_number' => $ticket->ticket_number,
                'subject' => $ticket->subject,
                'customer' => $ticket->customer ? ['id' => $ticket->customer->id, 'name' => $ticket->customer->name] : null,
                'assignee' => $ticket->assignee ? ['id' => $ticket->assignee->id, 'name' => $ticket->assignee->name] : null,
                'status' => $ticket->status->value,
                'priority' => $ticket->priority->value,
                'messages_count' => (int) $ticket->messages_count,
                'created_at' => $ticket->created_at?->toIso8601String(),
            ]);

        return Inertia::render('Tickets/Index', [
            'tickets' => $tickets,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'priority' => $priority,
            ],
            'counts' => [
                'open' => SupportTicket::query()->where('status', TicketStatus::Open->value)->count(),
                'in_progress' => SupportTicket::query()->where('status', TicketStatus::InProgress->value)->count(),
                'resolved' => SupportTicket::query()->where('status', TicketStatus::Resolved->value)->count(),
                'closed' => SupportTicket::query()->where('status', TicketStatus::Closed->value)->count(),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', SupportTicket::class);

        return Inertia::render('Tickets/Create', [
            'customers' => Customer::query()->orderBy('name')->get(['id', 'name', 'email']),
            'orders' => Order::query()
                ->latest()
                ->limit(100)
                ->get(['id', 'order_number', 'customer_id'])
                ->map(fn (Order $order): array => [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'customer_id' => $order->customer_id,
                ])
                ->all(),
            'admins' => User::query()
                ->where('is_admin', true)
                ->orderBy('name')
                ->get(['id', 'name'])
                ->all(),
            'selectedCustomer' => $request->integer('customer_id') ?: null,
        ]);
    }

    public function store(StoreTicketRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $actor = $request->user();

        $ticket = DB::transaction(function () use ($validated, $actor): SupportTicket {
            $ticket = SupportTicket::query()->create([
                'ticket_number' => $this->references->ticketNumber(),
                'customer_id' => $validated['customer_id'],
                'order_id' => $validated['order_id'] ?? null,
                'assigned_to' => $validated['assigned_to'] ?? null,
                'subject' => $validated['subject'],
                'description' => $validated['description'],
                'status' => TicketStatus::Open,
                'priority' => TicketPriority::from($validated['priority']),
            ]);

            $ticket->messages()->create([
                'user_id' => null,
                'is_customer' => true,
                'body' => $validated['description'],
            ]);

            $this->activity->log($actor, 'ticket.created', "Created ticket {$ticket->ticket_number}", $ticket);

            return $ticket;
        });

        return redirect()->route('tickets.show', $ticket)->with('success', "Tiket {$ticket->ticket_number} berhasil dibuat.");
    }

    public function show(SupportTicket $ticket): Response
    {
        $this->authorize('view', $ticket);

        $ticket->load(['customer', 'order:id,order_number', 'assignee:id,name', 'messages.user:id,name']);

        $timeline = ActivityLog::query()
            ->with('user:id,name')
            ->where('subject_type', $ticket->getMorphClass())
            ->where('subject_id', $ticket->id)
            ->latest('created_at')
            ->limit(20)
            ->get()
            ->map(fn (ActivityLog $log): array => [
                'id' => $log->id,
                'user' => $log->user?->name ?? 'System',
                'action' => $log->action,
                'description' => $log->description,
                'created_at' => $log->created_at?->toIso8601String(),
            ])
            ->all();

        return Inertia::render('Tickets/Show', [
            'ticket' => [
                'id' => $ticket->id,
                'ticket_number' => $ticket->ticket_number,
                'subject' => $ticket->subject,
                'description' => $ticket->description,
                'status' => $ticket->status->value,
                'priority' => $ticket->priority->value,
                'assigned_to' => $ticket->assigned_to,
                'created_at' => $ticket->created_at?->toIso8601String(),
                'updated_at' => $ticket->updated_at?->toIso8601String(),
                'customer' => [
                    'id' => $ticket->customer->id,
                    'name' => $ticket->customer->name,
                    'email' => $ticket->customer->email,
                ],
                'order' => $ticket->order ? [
                    'id' => $ticket->order->id,
                    'order_number' => $ticket->order->order_number,
                ] : null,
                'assignee' => $ticket->assignee ? ['id' => $ticket->assignee->id, 'name' => $ticket->assignee->name] : null,
                'messages' => $ticket->messages
                    ->sortBy('created_at')
                    ->values()
                    ->map(fn (TicketMessage $message): array => [
                        'id' => $message->id,
                        'author' => $message->is_customer ? $ticket->customer->name.' (Pelanggan)' : ($message->user?->name ?? 'Admin'),
                        'is_customer' => $message->is_customer,
                        'body' => $message->body,
                        'created_at' => $message->created_at?->toIso8601String(),
                    ])
                    ->all(),
            ],
            'admins' => User::query()->where('is_admin', true)->orderBy('name')->get(['id', 'name']),
            'timeline' => $timeline,
        ]);
    }

    public function update(UpdateTicketRequest $request, SupportTicket $ticket): RedirectResponse
    {
        $validated = $request->validated();

        if (array_key_exists('status', $validated)) {
            $ticket->status = TicketStatus::from($validated['status']);
        }

        if (array_key_exists('priority', $validated)) {
            $ticket->priority = TicketPriority::from($validated['priority']);
        }

        if (array_key_exists('assigned_to', $validated)) {
            $ticket->assigned_to = $validated['assigned_to'];
        }

        $ticket->save();

        $this->activity->log($request->user(), 'ticket.updated', "Updated ticket {$ticket->ticket_number}", $ticket, [
            'status' => $ticket->status->value,
            'priority' => $ticket->priority->value,
        ]);

        return back()->with('success', 'Tiket berhasil diperbarui.');
    }

    public function reply(TicketReplyRequest $request, SupportTicket $ticket): RedirectResponse
    {
        $validated = $request->validated();

        $ticket->messages()->create([
            'user_id' => $request->user()->id,
            'is_customer' => (bool) ($validated['is_customer'] ?? false),
            'body' => $validated['body'],
        ]);

        if ($ticket->status === TicketStatus::Open && ! ($validated['is_customer'] ?? false)) {
            $ticket->status = TicketStatus::InProgress;
            $ticket->save();
        }

        $this->activity->log($request->user(), 'ticket.replied', "Replied to ticket {$ticket->ticket_number}", $ticket);

        return back()->with('success', 'Balasan terkirim.');
    }

    public function destroy(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $this->authorize('delete', $ticket);

        $number = $ticket->ticket_number;
        $ticket->delete();

        $this->activity->log($request->user(), 'ticket.deleted', "Deleted ticket {$number}");

        return redirect()->route('tickets.index')->with('success', 'Tiket berhasil dihapus.');
    }
}
