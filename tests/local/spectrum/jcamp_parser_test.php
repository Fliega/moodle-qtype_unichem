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

namespace qtype_unichem\local\spectrum;

use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(jcamp_parser::class)]
#[CoversClass(asdf_decoder::class)]
#[CoversClass(peak_picker::class)]
#[CoversClass(trace::class)]
#[CoversClass(spectrum_type::class)]
#[CoversClass(spectrum_exception::class)]
/**
 * Tests for reading JCAMP-DX files.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\spectrum\jcamp_parser
 * @covers     \qtype_unichem\local\spectrum\asdf_decoder
 * @covers     \qtype_unichem\local\spectrum\peak_picker
 * @covers     \qtype_unichem\local\spectrum\trace
 * @covers     \qtype_unichem\local\spectrum\spectrum_type
 * @covers     \qtype_unichem\local\spectrum\spectrum_exception
 */
final class jcamp_parser_test extends \basic_testcase {
    /**
     * A file with one block.
     *
     * @param string[] $records Records.
     * @return string
     */
    private static function write(array $records): string {
        $text = '';
        foreach (['TITLE' => 'Sample', 'JCAMP-DX' => '5.01'] + $records + ['END' => ''] as $name => $value) {
            $text .= "##$name= $value\r\n";
        }
        return $text;
    }

    public function test_compressed_numbers(): void {
        $expected = [10.0, 12.0, 14.0, 13.0, 13.0, 13.0, 20.0, 21.0];
        $this->assertSame($expected, asdf_decoder::decode("1A0KKj%TP\n7B0J"));
        $this->assertSame($expected, asdf_decoder::decode("1 10 12 14 13\n5 13 13 20 21"));
        $this->assertSame($expected, asdf_decoder::decode("1+10+12+14+13\n5+13+13+20+21"));
        $this->assertSame([-12.0, -12.0, -12.0, 5.0], asdf_decoder::decode('400.0a2UE'));
        $this->assertSame([0.00012, -300.0], asdf_decoder::decode('1.0, 1.2E-4, -3.0E+2'));
    }

    public function test_damaged_numbers(): void {
        // The check value at the start of the second line is wrong; a repetition or difference has nothing to refer to.
        foreach (["1A0KK\n3B9J", '1T', '1K', '1A0?', 'xA0', '1A0s99999999', '1A0' . str_repeat('s99999', 9)] as $table) {
            try {
                asdf_decoder::decode($table);
                $this->fail($table);
            } catch (spectrum_exception $e) {
                $this->assertStringStartsWith('errorjcamp', $e->errorcode);
            }
        }
    }

    public function test_infrared_spectrum(): void {
        $heights = [];
        for ($place = 400; $place <= 4000; $place += 2) {
            $heights[] = (int)round(950 - 800 / (1 + (($place - 1715) / 15) ** 2) - 300 / (1 + (($place - 2950) / 20) ** 2));
        }
        $lines = '';
        foreach (array_chunk($heights, 10, true) as $chunk) {
            $lines .= (400 + 2 * array_key_first($chunk)) . ' ' . implode(' ', $chunk) . "\n";
        }
        $spectrum = jcamp_parser::parse(self::write([
            'DATA TYPE' => 'INFRARED SPECTRUM $$ a comment', 'XUNITS' => '1/CM', 'YUNITS' => 'TRANSMITTANCE', 'FIRSTX' => '400',
            'LASTX' => '4000', 'XFACTOR' => '1', 'YFACTOR' => '0.001', 'XYDATA' => "(X++(Y..Y))\n$lines",
        ]));
        $this->assertSame(['type', 'name', 'peaks', 'trace'], array_keys($spectrum));
        $this->assertSame(['IR', 'Sample'], [$spectrum['type'], $spectrum['name']]);
        $this->assertSame(['p1', 'p2'], array_column($spectrum['peaks'], 'peak_id'));
        [$first, $second] = array_column($spectrum['peaks'], 'position');
        $this->assertEqualsWithDelta(2950, $first, 2);
        $this->assertEqualsWithDelta(1715, $second, 2);
        $trace = trace::from_data($spectrum['trace']);
        $this->assertSame([400.0, 4000.0, 0, trace::HEIGHT], [$trace->from, $trace->to, min($trace->values), max($trace->values)]);
    }

    public function test_nmr_spectrum_of_an_instrument(): void {
        // 4096 points from 10 ppm down to 0 ppm at 400 MHz, a line at 2.1 ppm. The reference says that point 1 is at 10 ppm.
        $table = '';
        for ($index = 0; $index < 4096; $index++) {
            $place = 10 - 10 * $index / 4095;
            $table .= ($index % 8 ? ' ' : "\n" . (4096 - $index) . ' ') . (int)round(10000 / (1 + (($place - 2.1) / 0.01) ** 2));
        }
        $link = "##TITLE= Outer\n##DATA TYPE= LINK\n##BLOCKS= 1\n";
        $spectrum = jcamp_parser::parse($link . self::write([
            'DATA TYPE' => 'NMR SPECTRUM', 'DATA CLASS' => 'NTUPLES', '.OBSERVE FREQUENCY' => '400.0', '.OBSERVE NUCLEUS' => '^1H',
            '.SOLVENT NAME' => 'CDCl3', '.SHIFT REFERENCE' => 'INTERNAL, TMS, 1, 10.0',
            'NTUPLES' => 'NMR SPECTRUM', 'SYMBOL' => 'X, R, I, N', 'UNITS' => 'HZ, ARBITRARY UNITS, ARBITRARY UNITS, ',
            'FACTOR' => '1.0, 2.0, 2.0, 1', 'FIRST' => '5000, 0, 0, 1', 'LAST' => '1000, 0, 0, 2', 'PAGE' => 'N=1',
            'DATA TABLE' => '(X++(R..R)), XYDATA' . $table,
        ]));
        $this->assertSame(['1H_NMR', 'CDCl3', 400.0], [$spectrum['type'], $spectrum['solvent'], $spectrum['frequency_mhz']]);
        $this->assertSame([2.1], array_column($spectrum['peaks'], 'position'));
        // Thinning out the points must not lose the narrow line.
        $trace = trace::from_data($spectrum['trace']);
        $this->assertCount(2000, $trace->values);
        $highest = $trace->from + ($trace->to - $trace->from) * array_search(trace::HEIGHT, $trace->values, true) / 1999;
        $this->assertEqualsWithDelta(2.1, $highest, 0.02);
    }

    public function test_peak_tables(): void {
        $records = ['DATA TYPE' => 'MASS SPECTRUM', 'XUNITS' => 'M/Z', 'PEAK TABLE' => "(XY..XY)\n15,120 43,1000\n58,250 59,2"];
        $spectrum = jcamp_parser::parse(self::write($records));
        $this->assertSame([15.0, 43.0, 58.0], array_column($spectrum['peaks'], 'position'));
        $this->assertSame([12.0, 100.0, 25.0], array_column($spectrum['peaks'], 'intensity'));
        $this->assertArrayNotHasKey('trace', $spectrum);
        $records = [
            'DATA TYPE' => 'NMR PEAK TABLE', '.OBSERVE NUCLEUS' => '^13C', '.OBSERVE FREQUENCY' => '100', 'XUNITS' => 'HZ',
            'PEAK ASSIGNMENTS' => "(XYA)\n(3080, 50, <CH3>)\n(20600, 20, <CO>)",
        ];
        $this->assertSame([206.0, 30.8], array_column(jcamp_parser::parse(self::write($records))['peaks'], 'position'));
    }

    public function test_files_that_cannot_be_read(): void {
        $table = ['XYDATA' => "(X++(Y..Y))\n1 5 6 7", 'FIRSTX' => '1000', 'LASTX' => '3000'];
        $wrong = [
            'data' => [
                self::write(['DATA TYPE' => 'INFRARED SPECTRUM', 'LASTX' => '1E999'] + $table),
                self::write(['DATA TYPE' => 'INFRARED SPECTRUM', 'YFACTOR' => '1E999'] + $table),
                '', 'CCO', self::write(['DATA TYPE' => 'INFRARED SPECTRUM']),
                self::write(['DATA TYPE' => 'INFRARED SPECTRUM', 'XYDATA' => "(X++(Y..Y))\n1 5 6"]),
                self::write(['DATA TYPE' => 'INFRARED SPECTRUM', 'XYDATA' => "(X++(Y..Y))\n1 5 5 5"] + $table),
                self::write(['DATA TYPE' => 'INFRARED SPECTRUM', 'LASTX' => '90000'] + $table),
                self::write(['DATA TYPE' => 'MASS SPECTRUM', 'PEAK TABLE' => "(XY..XY)\n"]),
                self::write(['DATA TYPE' => 'NMR SPECTRUM', '.OBSERVE NUCLEUS' => '1H', 'DATA TABLE' => "(X++(R..R))\n1 2 3"]),
            ],
            'type' => [
                self::write(['DATA TYPE' => 'RAMAN SPECTRUM'] + $table),
                self::write(['DATA TYPE' => 'NMR FID', '.OBSERVE NUCLEUS' => '^1H'] + $table),
                self::write(['DATA TYPE' => 'NMR SPECTRUM', '.OBSERVE NUCLEUS' => '^19F'] + $table),
            ],
            'frequency' => [self::write(['DATA TYPE' => 'NMR SPECTRUM', '.OBSERVE NUCLEUS' => '^1H', 'XUNITS' => 'HZ'] + $table)],
            'toolarge' => [str_repeat(' ', jcamp_parser::MAX_SIZE + 1)],
        ];
        foreach ($wrong as $reason => $texts) {
            foreach ($texts as $text) {
                try {
                    jcamp_parser::parse($text);
                    $this->fail(substr($text, 0, 200));
                } catch (spectrum_exception $e) {
                    $this->assertSame('errorjcamp' . $reason, $e->errorcode, substr($text, 0, 200));
                }
            }
        }
    }

    public function test_traces_in_definitions(): void {
        $this->assertSame([0, 5, 999], trace::from_data(['from' => 0, 'to' => 1.5, 'values' => '0 5 999'])->values);
        $wrong = [
            5, [], ['from' => 1, 'to' => 1, 'values' => '1 2'], ['from' => 0, 'to' => 1, 'values' => '1'],
            ['from' => 0, 'to' => 1, 'values' => [1, 2]], ['from' => 0, 'to' => 1, 'values' => '1 2000'],
            ['from' => 0, 'to' => 1, 'values' => "1 2\n"], ['from' => '0', 'to' => 1, 'values' => '1 2'],
            ['from' => 0, 'to' => 1, 'values' => '1 2', 'x' => 1],
            ['from' => 0, 'to' => 1, 'values' => implode(' ', array_fill(0, 2001, 1))],
        ];
        foreach ($wrong as $data) {
            $this->assertNull(trace::from_data($data));
        }
    }
}
