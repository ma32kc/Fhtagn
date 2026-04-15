<?php

declare(strict_types=1);

namespace App\Domain\Order\ValueObject;

final readonly class CardPayment
{
    public string $method;

    public function __construct()
    {
        $this->method = 'card';
    }
}
