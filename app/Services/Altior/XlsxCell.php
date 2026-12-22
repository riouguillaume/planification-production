<?php

namespace App\Services\Altior;

/**
 * Valeur d'une cellule. Pour une date, `value` est au format AAAA-MM-JJ.
 */
final readonly class XlsxCell
{
    public const TEXT = 'text';

    public const DATE = 'date';

    public const ERROR = 'error';

    public function __construct(public string $type, public string $value) {}

    public function isDate(): bool
    {
        return $this->type === self::DATE;
    }

    public function isError(): bool
    {
        return $this->type === self::ERROR;
    }
}
