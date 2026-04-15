<?php

declare(strict_types=1);

namespace App\Domain\Order\ValueObject;

use InvalidArgumentException;

final readonly class CreditPayment
{
    public string $method;

    public function __construct(
        public string $provider,
        public int $termMonths,
    ) {
        if (trim($this->provider) === '') {
            throw new InvalidArgumentException('Credit provider is required.');
        }

        if ($this->termMonths <= 0) {
            throw new InvalidArgumentException('Credit term must be positive.');
        }

        $this->method = 'credit';
    }
}
