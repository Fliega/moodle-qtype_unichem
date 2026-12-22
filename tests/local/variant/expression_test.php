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

#[CoversClass(expression::class)]
#[CoversClass(condition::class)]
#[CoversClass(variant_exception::class)]
/**
 * Tests of calculations and conditions in rules for random variants.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\variant\expression
 * @covers     \qtype_unichem\local\variant\condition
 * @covers     \qtype_unichem\local\variant\variant_exception
 */
final class expression_test extends \advanced_testcase {
    /**
     * Calculations with their results.
     *
     * @return array[]
     */
    public static function results(): array {
        return [
            ['1 + 2 * 3', 7.0], ['-2^2', -4.0], ['2^3^2', 512.0], ['2^-1', 0.5], ['(1 + 2) * -3', -9.0], ['8 / 4 / 2', 1.0],
            ['5 - 3 - 1', 1.0], ['1.5e2 + .5', 150.5], ['sqrt(a.ka) * b', 6.0], ['-log(0.001)', 3.0], ['ln(exp(2))', 2.0],
            ['round(3.14159, 2)', 3.14], ['round(2.6)', 3.0], ['min(3, b, 5) + max(1, b)', 4.0], ['abs(-b)', 2.0],
            ['1 / 0', null], ['0^-1', null], ['sqrt(-1)', null], ['log(0)', null], ['ln(-1)', null], ['(-8)^0.5', null],
            ['exp(1000)', null],
        ];
    }

    /**
     * Results of calculations.
     *
     * @dataProvider results
     * @param string $text Calculation.
     * @param float|null $expected Result, null if there is none.
     */
    #[DataProvider('results')]
    public function test_evaluate(string $text, ?float $expected): void {
        $result = (new expression($text))->evaluate(['a.ka' => 9, 'b' => 2]);
        $expected === null ? $this->assertNull($result) : $this->assertEqualsWithDelta($expected, $result, 1e-12);
    }

    /**
     * Texts that are no calculations.
     *
     * @return array[]
     */
    public static function mistakes(): array {
        return array_map(static fn(string $text): array => [$text], [
            '', '1 +', '(1', '1)', '1 2', 'system(1)', 'sqrt()', 'sqrt(1, 2)', 'a b', '$a', 'a;b', '"a"', "\x60ls\x60", 'min',
            str_repeat('1+', 300) . '1', '.', '2 ** 3', 'a.b.c',
        ]);
    }

    /**
     * Mistakes are found when the text is read. A name of a function without brackets is an ordinary name.
     *
     * @dataProvider mistakes
     * @param string $text Text.
     */
    #[DataProvider('mistakes')]
    public function test_mistakes(string $text): void {
        if ($text === 'min') {
            $this->assertSame(['min'], (new expression($text))->get_names());
            return;
        }
        $this->expectException(variant_exception::class);
        new expression($text);
    }

    public function test_text_is_no_number(): void {
        $this->expectException(variant_exception::class);
        (new expression('a + 1'))->evaluate(['a' => 'CCO']);
    }

    /**
     * Conditions with their results.
     *
     * @return array[]
     */
    public static function conditions(): array {
        return [
            ['x < 1', true], ['x > 1', false], ['x + 0.2 = 0.3', true], ['x + 0.2 != 0.3', false], ['x + 0.2 <= 0.3', true],
            ['x + 0.2 > 0.3', false], ['x >= 0.1', true], ['1 / 0 > 0', false],
        ];
    }

    /**
     * Results of conditions.
     *
     * @dataProvider conditions
     * @param string $text Condition.
     * @param bool $expected Whether it is met.
     */
    #[DataProvider('conditions')]
    public function test_condition(string $text, bool $expected): void {
        $this->assertSame($expected, (new condition($text))->is_met(['x' => 0.1]));
    }

    public function test_condition_needs_one_comparison(): void {
        $this->expectException(variant_exception::class);
        new condition('1 < x < 2');
    }
}
