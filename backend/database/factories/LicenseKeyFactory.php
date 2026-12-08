<?php

namespace Database\Factories;

use App\Enums\KeyStatus;
use App\Models\LicenseKey;
use App\Models\Offer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LicenseKey>
 */
class LicenseKeyFactory extends Factory
{
    public function definition(): array
    {
        return [
            'offer_id' => Offer::factory(),
            'code' => LicenseKey::generateCode(),
            'status' => KeyStatus::Available,
        ];
    }

    /** A key that was already sold: LicenseKey::factory()->sold()->create(). */
    public function sold(): static
    {
        return $this->state(fn () => [
            'status' => KeyStatus::Sold,
            'sold_at' => now(),
        ]);
    }
}
