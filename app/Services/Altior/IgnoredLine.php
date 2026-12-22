<?php

namespace App\Services\Altior;

/**
 * Ligne ignorée, avec son numéro de ligne Excel et la raison montrée à
 * l'utilisateur (003, I6).
 */
final readonly class IgnoredLine
{
    public function __construct(public int $line, public ?string $number, public string $reason) {}
}
