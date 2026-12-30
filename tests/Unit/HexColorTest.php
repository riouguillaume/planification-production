<?php

namespace Tests\Unit;

use App\Enums\OperationColor;
use App\Support\HexColor;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Couleurs des types d'opérations (ADR 0016). Les fonds de référence sont
 * les mêmes que dans tests/js/colors.test.js.
 */
class HexColorTest extends TestCase
{
    public function test_normalizes_only_six_digit_codes(): void
    {
        foreach (['#a1b2c3', 'A1B2C3', ' #A1b2C3 '] as $typed) {
            $this->assertSame('#A1B2C3', HexColor::normalize($typed));
        }

        foreach (['#ABC', 'blue', '', "#A1B2C3\n#"] as $typed) {
            $this->assertSame($typed, HexColor::normalize($typed));
        }
    }

    public function test_tint_is_a_light_shade(): void
    {
        $this->assertSame('#CCE3F0', HexColor::tint('#0072B2'));
        $this->assertSame('#FFFFFF', HexColor::tint('#FFFFFF'));
        $this->assertSame('#CCCCCC', HexColor::tint('#000000'));
    }

    public function test_label_is_the_preset_name_or_the_code(): void
    {
        $this->assertSame('Vert sapin', HexColor::label('#1A5F2B'));
        $this->assertSame('#A1B2C3', HexColor::label('#A1B2C3'));
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function backgrounds(): array
    {
        return [
            'noir' => ['#000000', false],
            'blanc' => ['#FFFFFF', true],
            'bleu' => ['#0072B2', false],
            'vert' => ['#009E73', true],
            'magenta' => ['#DF00C1', true],
            'gris juste sous le seuil' => ['#757575', false],
            'gris juste au-dessus du seuil' => ['#767676', true],
        ];
    }

    #[DataProvider('backgrounds')]
    public function test_text_is_black_or_white_by_contrast(string $color, bool $dark): void
    {
        $this->assertSame($dark, HexColor::needsDarkText($color));
    }

    public function test_presets_are_distinct_and_stored_in_normal_form(): void
    {
        $values = array_map(fn (OperationColor $color) => $color->value, OperationColor::cases());

        $this->assertCount(20, array_unique($values));
        $this->assertCount(20, array_unique(array_map(fn (OperationColor $color) => $color->label(), OperationColor::cases())));

        foreach ($values as $value) {
            $this->assertMatchesRegularExpression(HexColor::PATTERN, $value);
        }
    }
}
