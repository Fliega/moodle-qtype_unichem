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

/**
 * Reads tables of JCAMP-DX files in which the numbers can be compressed.
 *
 * Letters stand for the sign and the first digit of a number (SQZ), of a difference to the number before (DIF), or of how often
 * the one before is repeated (DUP).
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class asdf_decoder {
    /** @var int Largest number of values. */
    public const MAX_VALUES = 600000;

    /** @var string Numbers by their first letter: 0 to 9, then -1 to -9. */
    private const SQUEEZED = '@ABCDEFGHIabcdefghi';

    /** @var string Differences by their first letter: 0 to 9, then -1 to -9. */
    private const DIFFERENCES = '%JKLMNOPQRjklmnopqr';

    /** @var string Repetitions by their first letter: 1 to 9. */
    private const REPEATS = 'STUVWXYZs';

    /** @var float[] Values so far. */
    private array $values = [];

    /** @var float|null Last difference, null if the last value was not given as one. */
    private ?float $difference = null;

    /**
     * Read a table with one position and many values in each line.
     *
     * @param string $table Lines.
     * @return float[] Values without the positions.
     * @throws spectrum_exception If it cannot be read.
     */
    public static function decode(string $table): array {
        $decoder = new self();
        // An E is an exponent only if the table has no other letters and a sign follows.
        $isplain = !preg_match('~[@%A-DF-Za-df-z]|[Ee](?![+-]\d)~', $table);
        foreach (preg_split('~\R~', trim($table)) as $line) {
            $line = trim($line);
            if ($line !== '') {
                $isplain ? $decoder->read_plain($line) : $decoder->read_line($line);
            }
            if (count($decoder->values) > self::MAX_VALUES) {
                throw new spectrum_exception('toolarge');
            }
        }
        return $decoder->values;
    }

    /**
     * Read numbers from a text.
     *
     * @param string $text Text.
     * @return float[]
     */
    public static function read_numbers(string $text): array {
        preg_match_all('~[+-]?(?:\d+\.?\d*|\.\d+)(?:[Ee][+-]?\d+)?~', $text, $matches);
        return array_map('floatval', $matches[0]);
    }

    /**
     * Read a line without compression.
     *
     * @param string $line Line.
     */
    private function read_plain(string $line): void {
        array_push($this->values, ...array_slice(self::read_numbers($line), 1));
    }

    /**
     * Read a line that can have compressed numbers.
     *
     * @param string $line Line.
     * @throws spectrum_exception If it cannot be read.
     */
    private function read_line(string $line): void {
        $pattern = '~\G[\s,;]*(?:([@A-Ia-i%J-Rj-rS-Zs+-]?)(\d*\.?\d*))~';
        if (!preg_match('~^[+-]?\d*\.?\d+\.?~', $line, $start)) {
            throw new spectrum_exception('data');
        }
        $offset = strlen($start[0]);
        // After a difference, the first value of a line repeats the last one as a check.
        $check = $this->difference !== null ? end($this->values) : null;
        $isfirst = true;
        while ($offset < strlen($line)) {
            preg_match($pattern, $line, $matches, 0, $offset);
            [$whole, $letter, $digits] = $matches;
            if ($letter . $digits === '') {
                if (trim(substr($line, $offset), " \t,;") === '') {
                    break;
                }
                throw new spectrum_exception('data');
            }
            $offset += strlen($whole);
            $this->add($letter, $digits);
            if ($isfirst && $check !== null) {
                if (abs(array_pop($this->values) - $check) > 1) {
                    throw new spectrum_exception('data');
                }
            }
            $isfirst = false;
        }
    }

    /**
     * Add the values of one number.
     *
     * @param string $letter Letter or sign, possibly empty.
     * @param string $digits Other digits.
     * @throws spectrum_exception If it cannot be read.
     */
    private function add(string $letter, string $digits): void {
        $repeats = $letter === '' ? false : strpos(self::REPEATS, $letter);
        if ($repeats !== false) {
            $count = (int)(($repeats + 1) . $digits);
            if (!$this->values || count($this->values) + $count > self::MAX_VALUES) {
                throw new spectrum_exception('data');
            }
            for ($step = 1; $step < $count; $step++) {
                $this->values[] = end($this->values) + ($this->difference ?? 0.0);
            }
            return;
        }
        $place = $letter === '' ? false : strpos(self::DIFFERENCES, $letter);
        if ($place !== false) {
            if (!$this->values) {
                throw new spectrum_exception('data');
            }
            $this->difference = self::expand($place, $digits);
            $this->values[] = end($this->values) + $this->difference;
            return;
        }
        $this->difference = null;
        $place = $letter === '' ? false : strpos(self::SQUEEZED, $letter);
        if ($place === false && $digits === '') {
            throw new spectrum_exception('data');
        }
        $this->values[] = $place === false ? (float)($letter . $digits) : self::expand($place, $digits);
    }

    /**
     * The number that a letter and digits stand for.
     *
     * @param int $place Place of the letter in its list.
     * @param string $digits Other digits.
     * @return float
     */
    private static function expand(int $place, string $digits): float {
        return $place > 9 ? -(float)(($place - 9) . $digits) : (float)($place . $digits);
    }
}
