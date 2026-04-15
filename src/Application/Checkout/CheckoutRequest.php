<?php

declare(strict_types=1);

namespace App\Application\Checkout;

final readonly class CheckoutRequest
{
    /**
     * @param array<int, array{productId:int, productName:string, price:float, quantity:int}> $items
     * @param array<string, mixed> $delivery
     * @param array<string, mixed> $payment
     */
    public function __construct(
        public int $userId,
        public string $phone,
        public string $email,
        public array $items,
        public array $delivery,
        public array $payment,
    ) {
    }
}
