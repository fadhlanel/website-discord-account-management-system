<?php

namespace Database\Seeders;

use App\Enums\AccountStatus;
use App\Enums\CustomerSource;
use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Account;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Order;
use App\Models\SupportTicket;
use App\Models\Transaction;
use App\Models\User;
use App\Services\ReferenceGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production') || Customer::query()->exists()) {
            return;
        }

        DB::transaction(function (): void {
            $admin = User::query()->firstOrCreate(
                ['email' => env('DEV_ADMIN_EMAIL', 'admin@guildops.test')],
                [
                    'name' => 'Rendra Mahendra',
                    'password' => env('DEV_ADMIN_PASSWORD') ?: Str::password(20, symbols: false),
                    'is_admin' => true,
                    'email_verified_at' => now(),
                ],
            );

            $references = app(ReferenceGenerator::class);

            $accounts = $this->seedAccounts($references);
            $customers = $this->seedCustomers();
            $createdOrders = $this->seedOrders($references, $admin, $accounts, $customers);
            $this->seedTickets($references, $admin, $customers, $createdOrders);

            ActivityLog::query()->create([
                'user_id' => $admin->id,
                'action' => 'auth.login',
                'description' => 'Signed in to the admin panel',
                'created_at' => now()->subMinutes(35),
            ]);
        });
    }

    /**
     * @return Collection<int, Account>
     */
    private function seedAccounts(ReferenceGenerator $references)
    {
        $types = ['Basic', 'Aged', 'Verified', 'Nitro', 'Full Access'];
        $prices = [25000, 35000, 50000, 75000, 120000, 175000];
        $accounts = collect();

        for ($i = 0; $i < 140; $i++) {
            $createdAt = now()->subDays(rand(0, 300));
            $accountCreatedAt = now()->subDays(rand(45, 2500));

            $account = Account::query()->create([
                'code' => $references->accountCode(),
                'discord_username' => 'user'.fake()->unique()->numerify('####').'_'.Str::lower(Str::random(3)),
                'email' => 'acc'.fake()->unique()->numerify('####').'@gmail.com',
                'email_password' => 'Mail#'.Str::random(10),
                'discord_password' => 'Disc#'.Str::random(12),
                'account_type' => fake()->randomElement($types),
                'account_created_at' => $accountCreatedAt->toDateString(),
                'price' => fake()->randomElement($prices),
                'status' => AccountStatus::Available,
                'notes' => rand(1, 6) === 1 ? 'Sudah terverifikasi email dan nomor.' : null,
            ]);

            $account->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->saveQuietly();

            $accounts->push($account);
        }

        return $accounts;
    }

    /**
     * @return Collection<int, Customer>
     */
    private function seedCustomers()
    {
        $names = [
            'Bagas Prakoso', 'Nisa Aulia', 'Krisna Wijaya', 'Dimas Saputra', 'Tari Lestari',
            'Arya Nugraha', 'Melati Putri', 'Fajar Ramadhan', 'Intan Permata', 'Yoga Pratama',
            'Rizky Hidayat', 'Ayu Lestari', 'Bima Sakti', 'Citra Kirana', 'Dwi Kurniawan',
            'Eka Saputri', 'Galih Firmansyah', 'Hana Safitri',
        ];

        return collect($names)->map(function (string $name, int $index): Customer {
            $slug = Str::slug($name, '.');
            $createdAt = now()->subDays(rand(10, 180))->subMinutes(rand(0, 600));
            $source = match ($index % 3) {
                0 => CustomerSource::Discord,
                1 => CustomerSource::Whatsapp,
                default => CustomerSource::Manual,
            };

            $phone = '08'.fake()->numerify('##########');
            $discordUsername = Str::before($slug, '.').fake()->numerify('##');

            $customer = Customer::query()->create([
                'name' => $source === CustomerSource::Whatsapp ? $phone : $name,
                'email' => $source === CustomerSource::Discord ? null : $slug.'@example.com',
                'phone' => $source === CustomerSource::Discord ? null : $phone,
                'discord_id' => $source === CustomerSource::Discord ? fake()->unique()->numerify('##################') : null,
                'discord_username' => $source === CustomerSource::Whatsapp ? null : $discordUsername,
                'source' => $source,
                'notes' => $index % 4 === 0 ? 'Komunitas aktif, prefer komunikasi lewat tiket.' : null,
            ]);

            $customer->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->saveQuietly();

            return $customer;
        });
    }

    /**
     * @param  Collection<int, Account>  $accounts
     * @param  Collection<int, Customer>  $customers
     * @return Collection<int, Order>
     */
    private function seedOrders(ReferenceGenerator $references, User $admin, $accounts, $customers)
    {
        $methods = ['bank_transfer', 'qris', 'e_wallet', 'cash'];
        $pool = $accounts->shuffle()->values();
        $createdOrders = collect();
        $cursor = 0;

        for ($i = 0; $i < 52; $i++) {
            $createdAt = now()->subDays(rand(0, 89))->subHours(rand(0, 22))->subMinutes(rand(0, 59));
            $customer = $customers->random();

            $pickedCount = min(rand(1, 2), $pool->count() - $cursor);
            $picked = $pool->slice($cursor, max($pickedCount, 1))->values();
            $cursor += max($pickedCount, 1);

            $statusRoll = rand(1, 100);
            $status = match (true) {
                $statusRoll <= 52 => OrderStatus::Completed,
                $statusRoll <= 70 => OrderStatus::Processing,
                $statusRoll <= 86 => OrderStatus::Pending,
                default => OrderStatus::Cancelled,
            };

            $paymentStatus = match ($status) {
                OrderStatus::Completed => OrderPaymentStatus::Paid,
                OrderStatus::Processing => rand(1, 100) <= 65 ? OrderPaymentStatus::Paid : OrderPaymentStatus::Processing,
                OrderStatus::Pending => rand(1, 100) <= 35 ? OrderPaymentStatus::Processing : OrderPaymentStatus::Unpaid,
                OrderStatus::Cancelled => OrderPaymentStatus::Unpaid,
            };

            $total = 0.0;

            $order = Order::query()->create([
                'order_number' => $references->orderNumber(),
                'customer_id' => $customer->id,
                'status' => $status,
                'payment_status' => $paymentStatus,
                'subtotal' => '0',
                'total' => '0',
                'notes' => rand(1, 5) === 1 ? 'Mohon akun dikirim via DM Discord.' : null,
                'completed_at' => $status === OrderStatus::Completed ? $createdAt->copy()->addDays(rand(1, 6)) : null,
            ]);

            $order->forceFill([
                'created_at' => $createdAt,
                'updated_at' => $createdAt->copy()->addHours(rand(1, 48)),
            ])->saveQuietly();

            foreach ($picked as $account) {
                $price = (float) $account->price;
                $total += $price;

                $order->items()->create([
                    'account_id' => $account->id,
                    'account_username' => $account->discord_username,
                    'account_type' => $account->account_type,
                    'unit_price' => number_format($price, 2, '.', ''),
                    'line_total' => number_format($price, 2, '.', ''),
                ]);

                $accountStatus = match (true) {
                    $paymentStatus === OrderPaymentStatus::Paid => AccountStatus::Sold,
                    in_array($status, [OrderStatus::Cancelled], true) => AccountStatus::Available,
                    default => AccountStatus::Reserved,
                };

                $account->update(['status' => $accountStatus]);
            }

            Order::query()->whereKey($order->id)->update([
                'subtotal' => number_format($total, 2, '.', ''),
                'total' => number_format($total, 2, '.', ''),
            ]);

            $authoritative = Order::query()->findOrFail($order->id);
            $method = fake()->randomElement($methods);
            $transaction = null;

            if ($paymentStatus === OrderPaymentStatus::Paid) {
                $transaction = Transaction::query()->create([
                    'order_id' => $order->id,
                    'reference' => $references->transactionReference(),
                    'amount' => $authoritative->total,
                    'method' => $method,
                    'status' => PaymentStatus::Paid,
                    'verified_by' => $admin->id,
                    'verified_at' => $createdAt->copy()->addHours(rand(1, 10)),
                    'paid_at' => $createdAt->copy()->addHours(rand(1, 10)),
                ]);
            } elseif ($paymentStatus === OrderPaymentStatus::Processing) {
                $transaction = Transaction::query()->create([
                    'order_id' => $order->id,
                    'reference' => $references->transactionReference(),
                    'amount' => $authoritative->total,
                    'method' => $method,
                    'status' => PaymentStatus::Processing,
                    'notes' => 'Menunggu verifikasi pembayaran.',
                ]);
            }

            if ($transaction !== null) {
                $transaction->forceFill([
                    'created_at' => $createdAt,
                    'updated_at' => $transaction->paid_at ?? $createdAt,
                ])->saveQuietly();
            }

            $createdOrders->push($authoritative);

            if ($i < 10) {
                ActivityLog::query()->create([
                    'user_id' => $admin->id,
                    'action' => 'order.created',
                    'description' => "Created order {$authoritative->order_number}",
                    'subject_type' => $authoritative->getMorphClass(),
                    'subject_id' => $authoritative->id,
                    'metadata' => ['total' => $authoritative->total],
                    'created_at' => $createdAt,
                ]);

                if ($transaction !== null && $paymentStatus === OrderPaymentStatus::Paid) {
                    ActivityLog::query()->create([
                        'user_id' => $admin->id,
                        'action' => 'payment.verified',
                        'description' => "Verified payment for order {$authoritative->order_number}",
                        'subject_type' => $transaction->getMorphClass(),
                        'subject_id' => $transaction->id,
                        'metadata' => ['amount' => $transaction->amount],
                        'created_at' => $createdAt->copy()->addHours(2),
                    ]);
                }
            }
        }

        return $createdOrders;
    }

    /**
     * @param  Collection<int, Customer>  $customers
     * @param  Collection<int, Order>  $orders
     */
    private function seedTickets(ReferenceGenerator $references, User $admin, $customers, $orders): void
    {
        $ticketSubjects = [
            ['Akun Discord tidak bisa login setelah pembelian', TicketPriority::High],
            ['Minta ganti email akun yang sudah dibeli', TicketPriority::Low],
            ['Kredensial akun belum diterima via DM', TicketPriority::Medium],
            ['Password Discord mismatch saat pertama login', TicketPriority::High],
            ['Invoice pembayaran QRIS belum masuk', TicketPriority::Medium],
            ['Stok akun tipe Nitro habis, kapan restock?', TicketPriority::Low],
            ['Akun terkena verifikasi nomor telepon', TicketPriority::High],
            ['Minta refund untuk akun yang salah kirim', TicketPriority::Medium],
        ];

        $statuses = [
            TicketStatus::Open, TicketStatus::InProgress, TicketStatus::Resolved, TicketStatus::Closed,
            TicketStatus::Open, TicketStatus::InProgress, TicketStatus::Open, TicketStatus::Resolved,
        ];

        foreach ($ticketSubjects as $index => [$subject, $priority]) {
            $createdAt = now()->subDays(rand(0, 13))->subHours(rand(0, 20));
            $customer = $customers->random();
            $status = $statuses[$index];

            $ticket = SupportTicket::query()->create([
                'ticket_number' => $references->ticketNumber(),
                'customer_id' => $customer->id,
                'order_id' => $index % 3 === 0 ? $orders->random()->id : null,
                'assigned_to' => $status === TicketStatus::Open && $index % 2 === 0 ? null : $admin->id,
                'subject' => $subject,
                'description' => fake()->paragraph(3),
                'status' => $status,
                'priority' => $priority,
            ]);

            $ticket->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt->copy()->addHours(rand(1, 20))])->saveQuietly();

            $initial = $ticket->messages()->create([
                'user_id' => null,
                'is_customer' => true,
                'body' => $ticket->description,
            ]);
            $initial->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->saveQuietly();

            if ($status !== TicketStatus::Open) {
                $reply = $ticket->messages()->create([
                    'user_id' => $admin->id,
                    'is_customer' => false,
                    'body' => 'Terima kasih atas laporannya. Tim kami sedang memeriksa dan akan memperbarui tiket ini maksimal 1x24 jam.',
                ]);
                $replyAt = $createdAt->copy()->addHours(2);
                $reply->forceFill(['created_at' => $replyAt, 'updated_at' => $replyAt])->saveQuietly();
            }
        }
    }
}
