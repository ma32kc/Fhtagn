<?php

declare(strict_types=1);

namespace App\Domain\Order;

use App\Domain\Order\ValueObject\AddressDelivery;
use App\Domain\Order\ValueObject\CardPayment;
use App\Domain\Order\ValueObject\CreditPayment;
use App\Domain\Order\ValueObject\OrderItem;
use App\Domain\Order\ValueObject\PickupDelivery;

final readonly class Order
{
    /**
     * @param list<OrderItem> $items
     */
    private function __construct(
        public int $userId,
        public string $phone,
        public string $email,
        public array $items,
        public PickupDelivery|AddressDelivery $delivery,
        public CardPayment|CreditPayment $payment,
        public float $totalAmount,
        public string $status = 'new',
    ) {
    }

    /**
     * @param list<OrderItem> $items
     */
    public static function create(
        int $userId,
        string $phone,
        string $email,
        array $items,
        PickupDelivery|AddressDelivery $delivery,
        CardPayment|CreditPayment $payment,
    ): self {
        $totalAmount = 0.0;

        foreach ($items as $item) {
            $totalAmount += $item->lineTotal();
        }

        return new self(
            userId: $userId,
            phone: $phone,
            email: $email,
            items: $items,
            delivery: $delivery,
            payment: $payment,
            totalAmount: $totalAmount,
        );
    }
}
