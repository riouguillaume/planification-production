<?php

namespace App\Services\Altior;

/**
 * Ligne exploitable de l'export : un OF. Une valeur nulle est une cellule
 * vide, qui ne remplace jamais une valeur existante (003, Q2).
 */
final readonly class AltiorOrder
{
    public function __construct(
        public int $line,
        public string $number,
        public ?string $description,
        public ?string $customer,
        public ?string $deliveryDate,
    ) {}

    /**
     * Champs renseignés, hors numéro.
     *
     * @return array<string, string>
     */
    public function details(): array
    {
        return array_filter([
            'description' => $this->description,
            'customer' => $this->customer,
            'delivery_date' => $this->deliveryDate,
        ], fn (?string $value): bool => $value !== null);
    }
}
