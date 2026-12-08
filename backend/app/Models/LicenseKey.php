<?php

namespace App\Models;

use App\Enums\KeyStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A digital key (the code a buyer receives).
 *
 * Security:
 *  - The 'encrypted' cast encrypts the code with the app's APP_KEY before saving,
 *    and decrypts it when read. A leaked database dump shows no usable keys.
 *    (Django equivalent: an encrypted field from a package like django-fernet-fields.)
 *    Note: if APP_KEY changes, old keys can no longer be decrypted.
 *  - #[Hidden] keeps the code out of any automatic JSON output, so it is only
 *    shown where we add it on purpose (the buyer's own order).
 */
#[Fillable(['offer_id', 'code', 'status', 'order_item_id', 'sold_at'])]
#[Hidden(['code'])]
class LicenseKey extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'code' => 'encrypted',
            'status' => KeyStatus::class,   // DB string <-> PHP enum
            'sold_at' => 'datetime',
        ];
    }

    /**
     * Generates a clearly fake key like "PIKA-7KQ2-M9XD-3HTR".
     * Letters/digits that look alike (0/O, 1/I) are left out.
     */
    public static function generateCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $groups = [];

        for ($group = 0; $group < 3; $group++) {
            $chars = '';
            for ($i = 0; $i < 4; $i++) {
                $chars .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $groups[] = $chars;
        }

        return 'PIKA-'.implode('-', $groups);
    }

    /** @return BelongsTo<Offer, $this> */
    public function offer(): BelongsTo
    {
        return $this->belongsTo(Offer::class);
    }

    /** @return BelongsTo<OrderItem, $this> */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }
}
