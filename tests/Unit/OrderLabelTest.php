<?php

namespace Tests\Unit;

use App\Support\OrderLabel;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class OrderLabelTest extends TestCase
{
    /**
     * Mêmes cas que tests/js/orderLabel.test.js.
     *
     * @return array<string, array{?string, ?string, list<string>}>
     */
    public static function orders(): array
    {
        return [
            'client cité au début' => ['MEDIACO HEAVY LIFT', 'MEDIACO HEAVY LIFT - Support THL', ['MEDIACO HEAVY LIFT - Support THL']],
            'client cité au milieu' => ['Mediaco', 'Support pour MEDIACO, lot 2', ['Support pour MEDIACO, lot 2']],
            'casse et accents' => ['Société Été', 'SOCIETE ETE - bride', ['SOCIETE ETE - bride']],
            'accents décomposés' => ["Socie\u{301}te\u{301}", 'Société Nord', ['Société Nord']],
            'espaces' => [' MEDIACO  HEAVY LIFT', "Mediaco\u{A0}heavy   lift : support", ["Mediaco\u{A0}heavy   lift : support"]],
            'client absent de l’intitulé' => ['Chantier Nord', 'Bride DN150', ['Chantier Nord', 'Bride DN150']],
            'client cité en partie seulement' => ['MEDIACO HEAVY LIFT', 'MEDIACO - Support', ['MEDIACO HEAVY LIFT', 'MEDIACO - Support']],
            'sans client' => [null, 'Bride', ['Bride']],
            'sans intitulé' => ['Chantier Nord', null, ['Chantier Nord']],
            'sans client ni intitulé' => [null, null, []],
        ];
    }

    /**
     * @param  list<string>  $expected
     */
    #[DataProvider('orders')]
    public function test_customer_already_in_the_description_is_not_repeated(?string $customer, ?string $description, array $expected): void
    {
        $this->assertSame($expected, OrderLabel::details($customer, $description));
    }
}
