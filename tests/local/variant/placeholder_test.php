<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

declare(strict_types=1);

namespace qtype_unichem\local\variant;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(placeholder::class)]
/**
 * Tests of placeholders.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\variant\placeholder
 */
final class placeholder_test extends \advanced_testcase {
    /**
     * Values with a format and how they are written.
     *
     * @return array[]
     */
    public static function formats(): array {
        return [
            [0.1 + 0.2, '', '0.3'], [25, '', '25'], [100000, '', '100000'],
            [1.8e-5, '', '1.8 × 10⁻⁵'], [6.022e23, '', '6.022 × 10²³'],
            [0.25, '3', '0.250'], [0.0021124, '3', '0.00211'], [1.8e-5, '3', '1.80 × 10⁻⁵'], [1234, '3', '1230'],
            [0.9996, '3', '1.00'],
            [99.96, '3', '100'], [-0.0021, '1', '-0.002'], [0, '', '0'], [0, '3', '0.00'],
            [2.675, '.2', '2.67'], [2.6751, '.2', '2.68'],
            [-0.001, '.2', '0.00'], [7, '.1', '7.0'], ['CCO', '3', 'CCO'], [1e6, '1', '1 × 10⁶'],
        ];
    }

    /**
     * Writing of values.
     *
     * @dataProvider formats
     * @param int|float|string $value Value.
     * @param string $format Format.
     * @param string $expected Text.
     */
    #[DataProvider('formats')]
    public function test_format(int|float|string $value, string $format, string $expected): void {
        $this->assertSame($expected, placeholder::format($value, $format));
    }

    public function test_written_numbers_can_be_read_again(): void {
        foreach ([1.8e-5, 6.022e23, 0.25, 1234.5] as $value) {
            $quantity = \qtype_unichem\local\quantity\quantity::parse(placeholder::format($value, '4'));
            $this->assertEqualsWithDelta($value, $quantity->value, abs($value) * 1e-3);
            $this->assertSame('', $quantity->unit);
        }
    }

    public function test_fill(): void {
        $values = ['a' => 2.0, 'b' => 0.1 + 0.2, 's.x' => 'CCO', 'n' => 3];
        $data = [
            'one' => '{{a}}', 'two' => ['{{ b }}', '{{b:2}} M'], 'given' => '{{a}}', 'text' => '{{s.x}} and {{n}}',
            'four' => 5, 'five' => true,
        ];
        $this->assertSame([
            'one' => 2, 'two' => [0.3, '0.30 M'], 'given' => '2', 'text' => 'CCO and 3', 'four' => 5, 'five' => true,
        ], placeholder::fill($data, $values));
        $this->expectException(variant_exception::class);
        placeholder::fill('{{c}} M', $values);
    }

    public function test_fill_text(): void {
        $values = ['a' => '<b>', 'f' => 'SO4^2-', 'x' => 1.8e-5];
        $this->assertSame(
            '<p>&lt;b&gt;, 1.80 × 10⁻⁵, SO<sub>4</sub><sup>2' . "\u{2212}" . '</sup>, {{other}}</p>',
            placeholder::fill_text('<p>{{a}}, {{x:3}}, {{f:formula}}, {{other}}</p>', $values)
        );
        $this->assertSame(['a', 'f', 's.x'], placeholder::get_names('{{a}} {{ f:formula }} {{a:2}} {{s.x}} {{1}}'));
    }
}
