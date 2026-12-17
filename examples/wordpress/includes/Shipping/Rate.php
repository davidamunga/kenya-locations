<?php

declare(strict_types=1);

namespace KenyaLocationsExample\Shipping;

/** A matched delivery rate. A null cost means delivery is not available there. */
final readonly class Rate
{
    public function __construct(
        public ?float $cost,
        public string $matchedBy,
    ) {
    }

    public function isAvailable(): bool
    {
        return $this->cost !== null;
    }
}
