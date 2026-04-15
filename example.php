<?php

declare(strict_types=1);

use App\Application\Checkout\CheckoutRequest;
use App\Application\Checkout\CheckoutService;
use App\Domain\Order\Order;
use App\Domain\Order\OrderRepositoryInterface;

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/src/';

    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relativeClass = substr($class, strlen($prefix));
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (is_file($file)) {
        require $file;
    }
});

final class InMemoryOrderRepository implements OrderRepositoryInterface
{
    public function save(Order $order): int
    {
        return 10001;
    }
}

$service = new CheckoutService(new InMemoryOrderRepository());

$request = new CheckoutRequest(
    userId: 10,
    phone: '+79990000000',
    email: 'user@example.com',
    items: [
        [
            'productId' => 1001,
            'productName' => 'iPhone 15',
            'price' => 89990.00,
            'quantity' => 1,
        ],
        [
            'productId' => 1002,
            'productName' => 'AirPods Pro',
            'price' => 24990.00,
            'quantity' => 2,
        ],
    ],
    delivery: [
        'type' => 'address',
        'city' => 'Москва',
        'street' => 'Тверская',
        'house' => '1',
        'apartment' => '10',
    ],
    payment: [
        'method' => 'credit',
        'creditProvider' => 'Tinkoff',
        'creditTermMonths' => 12,
    ],
);

$orderId = $service->checkout($request);

echo "Created order #{$orderId}\n";
