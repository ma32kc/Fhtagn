<?php

declare(strict_types=1);

namespace App\Application\Checkout;

use App\Domain\Order\Order;
use App\Domain\Order\OrderRepositoryInterface;
use App\Domain\Order\ValueObject\AddressDelivery;
use App\Domain\Order\ValueObject\CardPayment;
use App\Domain\Order\ValueObject\CreditPayment;
use App\Domain\Order\ValueObject\OrderItem;
use App\Domain\Order\ValueObject\PickupDelivery;
use InvalidArgumentException;

final readonly class CheckoutService
{
    public function __construct(
        private OrderRepositoryInterface $orderRepository,
    ) {
    }

    public function checkout(CheckoutRequest $request): int
    {
        $this->validateContacts($request);
        $items = $this->buildItems($request);
        $delivery = $this->buildDelivery($request->delivery);
        $payment = $this->buildPayment($request->payment);

        $order = Order::create(
            userId: $request->userId,
            phone: $request->phone,
            email: $request->email,
            items: $items,
            delivery: $delivery,
            payment: $payment,
        );

        return $this->orderRepository->save($order);
    }

    private function validateContacts(CheckoutRequest $request): void
    {
        if ($request->userId <= 0) {
            throw new InvalidArgumentException('User id must be positive.');
        }

        if (!filter_var($request->email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Email format is invalid.');
        }

        if (trim($request->phone) === '') {
            throw new InvalidArgumentException('Phone is required.');
        }
    }

    /**
     * @return list<OrderItem>
     */
    private function buildItems(CheckoutRequest $request): array
    {
        if ($request->items === []) {
            throw new InvalidArgumentException('Order must contain at least one item.');
        }

        $items = [];

        foreach ($request->items as $item) {
            $items[] = new OrderItem(
                productId: $item['productId'],
                productName: $item['productName'],
                unitPrice: $item['price'],
                quantity: $item['quantity'],
            );
        }

        return $items;
    }

    private function buildDelivery(array $delivery): PickupDelivery|AddressDelivery
    {
        return match ($delivery['type'] ?? null) {
            'pickup' => new PickupDelivery((int) ($delivery['pickupPointId'] ?? 0)),
            'address' => new AddressDelivery(
                city: (string) ($delivery['city'] ?? ''),
                street: (string) ($delivery['street'] ?? ''),
                house: (string) ($delivery['house'] ?? ''),
                apartment: isset($delivery['apartment']) ? (string) $delivery['apartment'] : null,
            ),
            default => throw new InvalidArgumentException('Unsupported delivery type.'),
        };
    }

    private function buildPayment(array $payment): CardPayment|CreditPayment
    {
        return match ($payment['method'] ?? null) {
            'card' => new CardPayment(),
            'credit' => new CreditPayment(
                provider: (string) ($payment['creditProvider'] ?? ''),
                termMonths: (int) ($payment['creditTermMonths'] ?? 0),
            ),
            default => throw new InvalidArgumentException('Unsupported payment method.'),
        };
    }
}
