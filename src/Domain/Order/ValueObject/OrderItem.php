<?php

declare(strict_types=1);

namespace App\Domain\Order\ValueObject;

use InvalidArgumentException;

final readonly class OrderItem
{
    public function __construct(
        public int $productId,
        public string $productName,
        public float $unitPrice,
        public int $quantity,
    ) {
        if ($this->productId <= 0) {
            throw new InvalidArgumentException('Product id must be positive.');
        }

        if (trim($this->productName) === '') {
            throw new InvalidArgumentException('Product name is required.');
        }

        if ($this->unitPrice < 0) {
            throw new InvalidArgumentException('Unit price must be non-negative.');
        }

        if ($this->quantity <= 0) {
            throw new InvalidArgumentException('Quantity must be positive.');
        }
    }

    public function lineTotal(): float
    {
        return $this->unitPrice * $this->quantity;
    }
}
