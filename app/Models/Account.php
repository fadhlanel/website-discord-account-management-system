<?php

namespace App\Models;

use App\Enums\AccountStatus;
use Carbon\CarbonInterface;
use Database\Factories\AccountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code',
    'discord_username',
    'email',
    'email_password',
    'discord_password',
    'account_type',
    'account_created_at',
    'price',
    'status',
    'notes',
])]
class Account extends Model
{
    /** @use HasFactory<AccountFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'status' => AccountStatus::class,
            'account_created_at' => 'date',
            'email_password' => 'encrypted',
            'discord_password' => 'encrypted',
        ];
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Human readable account age in Indonesian, e.g. "2 tahun 3 bulan".
     */
    public function ageLabel(): ?string
    {
        /** @var CarbonInterface|null $createdAt */
        $createdAt = $this->account_created_at;

        if ($createdAt === null) {
            return null;
        }

        $diff = $createdAt->diff(now());

        $parts = [];

        if ($diff->y > 0) {
            $parts[] = "{$diff->y} tahun";
        }

        if ($diff->m > 0) {
            $parts[] = "{$diff->m} bulan";
        }

        if ($parts === [] || ($diff->y === 0 && $diff->d > 0)) {
            $parts[] = "{$diff->d} hari";
        }

        return implode(' ', array_slice($parts, 0, 2));
    }
}
