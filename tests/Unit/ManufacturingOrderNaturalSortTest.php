<?php

namespace Tests\Unit;

use App\Services\Planning\ManufacturingOrderPositions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tri naturel des numéros d'OF (spécification 002, C-20, C-58).
 */
class ManufacturingOrderNaturalSortTest extends TestCase
{
    /**
     * @param  list<string>  $numbers
     * @return list<string>
     */
    private function sorted(array $numbers): array
    {
        usort($numbers, ManufacturingOrderPositions::compareNumbers(...));

        return $numbers;
    }

    /**
     * C-58 : les suites de chiffres se comparent par valeur, zéros de tête
     * compris (défaut de strnatcmp : « OF-0125 » rangé avant « OF-2 »).
     */
    public function test_c58_expected_order_of_the_demonstration_numbers(): void
    {
        $this->assertSame(
            ['OF-2', 'of-3', 'OF-4', 'OF-10', 'OF-0125'],
            $this->sorted(['OF-0125', 'OF-10', 'OF-4', 'of-3', 'OF-2']),
        );
    }

    /**
     * C-58 : à valeur égale, le numéro qui a le moins de zéros de tête
     * d'abord.
     */
    public function test_c58_fewer_leading_zeros_first_at_equal_value(): void
    {
        $this->assertSame(-1, ManufacturingOrderPositions::compareNumbers('OF-125', 'OF-0125'));
        $this->assertSame(1, ManufacturingOrderPositions::compareNumbers('OF-0125', 'OF-125'));
        $this->assertSame(['OF-7', 'OF-07', 'OF-007', 'OF-8'], $this->sorted(['OF-007', 'OF-8', 'OF-07', 'OF-7']));
        // Une valeur plus grande l'emporte sur les zéros d'une suite précédente.
        $this->assertSame(-1, ManufacturingOrderPositions::compareNumbers('OF-01-1', 'OF-1-2'));
    }

    /**
     * C-20 : insensible à la casse et aux accents ; égalité complète : 0
     * (l'appelant départage par identifiant).
     */
    public function test_c20_case_and_accents_are_ignored(): void
    {
        $this->assertSame(0, ManufacturingOrderPositions::compareNumbers('OF-É1', 'of-e1'));
        $this->assertSame(['OF-1', 'ÔF-2', 'of-3'], $this->sorted(['of-3', 'ÔF-2', 'OF-1']));
    }

    /**
     * @return array<string, array{string, string, int}>
     */
    public static function pairs(): array
    {
        return [
            'préfixe plus court d\'abord' => ['OF', 'OF-1', -1],
            'chiffres avant lettres' => ['OF-1', 'OF-A', -1],
            'lettres comparées' => ['OF-A', 'OF-B', -1],
            'très grands nombres sans débordement' => ['OF-99999999999999999999999', 'OF-100000000000000000000000', -1],
            'suite numérique suivante' => ['OF-12-9', 'OF-12-10', -1],
            'identiques' => ['OF-12', 'OF-12', 0],
        ];
    }

    #[DataProvider('pairs')]
    public function test_pairwise_comparison(string $first, string $second, int $expected): void
    {
        $this->assertSame($expected, ManufacturingOrderPositions::compareNumbers($first, $second));
        $this->assertSame(-$expected, ManufacturingOrderPositions::compareNumbers($second, $first));
    }
}
