<?php

declare(strict_types=1);

namespace App\Domain\Order\ValueObject;

use InvalidArgumentException;

final readonly class AddressDelivery
{
    public function __construct(
        public string $city,
        public string $street,
        public string $house,
        public ?string $apartment = null,
    ) {
        if (trim($this->city) === '' || trim($this->street) === '' || trim($this->house) === '') {
            throw new InvalidArgumentException('Address delivery requires city, street and house.');
        }
    }
}
