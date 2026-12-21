<?php

namespace Tests\Feature;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TicketTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_can_view_tickets_index_with_counts(): void
    {
        SupportTicket::factory()->count(2)->create(['status' => TicketStatus::Open]);
        SupportTicket::factory()->create(['status' => TicketStatus::Closed]);

        $this->actingAs($this->admin)
            ->get('/tickets')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tickets/Index')
                ->has('tickets.data', 3)
                ->where('counts.open', 2)
                ->where('counts.closed', 1)
            );
    }

    public function test_admin_can_create_a_ticket_with_initial_customer_message(): void
    {
        $customer = Customer::factory()->create();
        $order = Order::factory()->for($customer)->create();

        $response = $this->actingAs($this->admin)->post('/tickets', [
            'customer_id' => $customer->id,
            'order_id' => $order->id,
            'assigned_to' => $this->admin->id,
            'subject' => 'Bot error saat member join',
            'description' => 'Sejak pagi bot tidak merespons member baru.',
            'priority' => 'high',
        ]);

        $ticket = SupportTicket::query()->firstOrFail();
        $response->assertRedirect("/tickets/{$ticket->id}");

        $this->assertMatchesRegularExpression('/^TKT-\d{8}-[A-Z0-9]{5}$/', $ticket->ticket_number);
        $this->assertSame(TicketStatus::Open, $ticket->status);
        $this->assertSame(TicketPriority::High, $ticket->priority);
        $this->assertSame($order->id, $ticket->order_id);
        $this->assertSame($this->admin->id, $ticket->assigned_to);

        $message = $ticket->messages()->firstOrFail();
        $this->assertTrue($message->is_customer);
        $this->assertNull($message->user_id);
        $this->assertSame('Sejak pagi bot tidak merespons member baru.', $message->body);

        $this->assertDatabaseHas('activity_logs', ['action' => 'ticket.created']);
    }

    public function test_ticket_validation_rejects_invalid_payload(): void
    {
        $this->actingAs($this->admin)
            ->post('/tickets', [
                'customer_id' => 999,
                'subject' => '',
                'description' => '',
                'priority' => 'urgent',
            ])
            ->assertSessionHasErrors(['customer_id', 'subject', 'description', 'priority']);
    }

    public function test_admin_reply_moves_open_ticket_to_in_progress(): void
    {
        $customer = Customer::factory()->create();
        $ticket = SupportTicket::factory()->for($customer)->create(['status' => TicketStatus::Open]);

        $this->actingAs($this->admin)
            ->post("/tickets/{$ticket->id}/messages", [
                'body' => 'Kami sedang memeriksa log bot.',
                'is_customer' => false,
            ])
            ->assertSessionHasNoErrors();

        $ticket->refresh();
        $this->assertSame(TicketStatus::InProgress, $ticket->status);

        $message = $ticket->messages()->latest('id')->firstOrFail();
        $this->assertFalse($message->is_customer);
        $this->assertSame($this->admin->id, $message->user_id);
        $this->assertDatabaseHas('activity_logs', ['action' => 'ticket.replied']);
    }

    public function test_customer_message_does_not_change_status(): void
    {
        $ticket = SupportTicket::factory()->create(['status' => TicketStatus::Open]);

        $this->actingAs($this->admin)
            ->post("/tickets/{$ticket->id}/messages", [
                'body' => 'Pelanggan menambahkan detail.',
                'is_customer' => true,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(TicketStatus::Open, $ticket->fresh()->status);
        $this->assertTrue($ticket->messages()->latest('id')->firstOrFail()->is_customer);
    }

    public function test_reply_requires_body(): void
    {
        $ticket = SupportTicket::factory()->create();

        $this->actingAs($this->admin)
            ->post("/tickets/{$ticket->id}/messages", ['body' => ''])
            ->assertSessionHasErrors('body');
    }

    public function test_admin_can_update_ticket_status_priority_and_assignee(): void
    {
        $ticket = SupportTicket::factory()->create();
        $agent = User::factory()->admin()->create();

        $this->actingAs($this->admin)
            ->patch("/tickets/{$ticket->id}", [
                'status' => 'resolved',
                'priority' => 'low',
                'assigned_to' => $agent->id,
            ])
            ->assertSessionHasNoErrors();

        $ticket->refresh();
        $this->assertSame(TicketStatus::Resolved, $ticket->status);
        $this->assertSame(TicketPriority::Low, $ticket->priority);
        $this->assertSame($agent->id, $ticket->assigned_to);
        $this->assertDatabaseHas('activity_logs', ['action' => 'ticket.updated']);
    }

    public function test_ticket_update_validates_enum_values(): void
    {
        $ticket = SupportTicket::factory()->create();

        $this->actingAs($this->admin)
            ->patch("/tickets/{$ticket->id}", [
                'status' => 'banana',
                'priority' => 'critical',
                'assigned_to' => 999,
            ])
            ->assertSessionHasErrors(['status', 'priority', 'assigned_to']);
    }

    public function test_ticket_detail_page_renders_thread_and_admins(): void
    {
        $ticket = SupportTicket::factory()->create();
        $ticket->messages()->create(['is_customer' => true, 'body' => 'Halo admin.']);

        $this->actingAs($this->admin)
            ->get("/tickets/{$ticket->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tickets/Show')
                ->where('ticket.id', $ticket->id)
                ->has('ticket.messages', 1)
                ->has('admins')
                ->has('timeline')
            );
    }

    public function test_ticket_can_be_deleted(): void
    {
        $ticket = SupportTicket::factory()->create();

        $this->actingAs($this->admin)
            ->delete("/tickets/{$ticket->id}")
            ->assertRedirect('/tickets');

        $this->assertDatabaseMissing('support_tickets', ['id' => $ticket->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'ticket.deleted']);
    }

    public function test_tickets_index_filters_by_status_priority_and_search(): void
    {
        SupportTicket::factory()->create(['subject' => 'Masalah unik bot', 'status' => TicketStatus::Open, 'priority' => TicketPriority::High]);
        SupportTicket::factory()->create(['status' => TicketStatus::Closed, 'priority' => TicketPriority::Low]);

        $this->actingAs($this->admin)
            ->get('/tickets?search=unik&status=open&priority=high')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tickets/Index')
                ->has('tickets.data', 1)
                ->where('tickets.data.0.subject', 'Masalah unik bot')
            );
    }

    public function test_non_admin_cannot_manage_tickets(): void
    {
        $user = User::factory()->create();
        $ticket = SupportTicket::factory()->create();

        $this->actingAs($user)->get('/tickets')->assertForbidden();
        $this->actingAs($user)->get("/tickets/{$ticket->id}")->assertForbidden();
        $this->actingAs($user)->delete("/tickets/{$ticket->id}")->assertForbidden();

        $this->assertDatabaseHas('support_tickets', ['id' => $ticket->id]);
    }
}
