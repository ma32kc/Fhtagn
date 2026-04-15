<?php

declare(strict_types=1);

namespace App\Domain\Order\ValueObject;

use InvalidArgumentException;

final readonly class PickupDelivery
{
    public function __construct(
        public int $pickupPointId,
    ) {
        if ($this->pickupPointId <= 0) {
            throw new InvalidArgumentException('Pickup point id must be positive.');
        }
    }
}
