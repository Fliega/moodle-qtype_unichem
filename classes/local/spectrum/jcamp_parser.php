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
 * Reads infrared, NMR and mass spectra from JCAMP-DX files.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class jcamp_parser {
    /** @var int Largest file in bytes. */
    public const MAX_SIZE = 4000000;

    /** @var int Largest number of peaks that are taken from a table. */
    private const MAX_PEAKS = 60;

    /** @var string[] Records with the data, by the names without spaces and marks. */
    private const TABLES = ['XYDATA', 'XYPOINTS', 'PEAKTABLE', 'PEAKASSIGNMENTS', 'DATATABLE'];

    /** @var array<string, string> Texts by the name of the record. */
    private array $records;

    /**
     * Constructor.
     *
     * @param string[] $records Texts by the name of the record.
     */
    private function __construct(array $records) {
        $this->records = $records;
    }

    /**
     * Read the first spectrum of a file.
     *
     * @param string $text Contents of the file.
     * @return array Entry for "spectra" in a definition.
     * @throws spectrum_exception If it cannot be read.
     */
    public static function parse(string $text): array {
        if (strlen($text) > self::MAX_SIZE) {
            throw new spectrum_exception('toolarge');
        }
        foreach (self::read_blocks(fix_utf8($text)) as $records) {
            if (array_intersect_key($records, array_flip(self::TABLES))) {
                return (new self($records))->read_spectrum();
            }
        }
        throw new spectrum_exception('data');
    }

    /**
     * Split a file into its blocks and records.
     *
     * @param string $text Contents of the file.
     * @return array<string, string>[] Records of each block. If a name comes twice, the first one stays.
     */
    private static function read_blocks(string $text): array {
        $text = preg_replace('~\$\$[^\r\n]*~', '', $text);
        $blocks = [];
        foreach (array_slice(preg_split('~^[ \t]*##~m', $text), 1) as $record) {
            [$name, $value] = explode('=', $record, 2) + [1 => ''];
            $name = strtoupper(preg_replace('~[\s\-/_]~', '', $name));
            if ($name === 'TITLE' || !$blocks) {
                $blocks[] = [];
            }
            $blocks[count($blocks) - 1] += [$name => trim($value)];
        }
        return $blocks;
    }

    /**
     * Read the spectrum of this block.
     *
     * @return array
     * @throws spectrum_exception If it cannot be read.
     */
    private function read_spectrum(): array {
        $type = $this->get_type();
        $spectrum = ['type' => $type->value];
        $title = trim(\core_text::substr(preg_split('~\R~', $this->records['TITLE'] ?? '')[0], 0, 200));
        if ($title !== '') {
            $spectrum['name'] = $title;
        }
        if ($type === spectrum_type::PROTON || $type === spectrum_type::CARBON) {
            $frequency = $this->get_number('.OBSERVEFREQUENCY');
            $solvent = trim($this->records['.SOLVENTNAME'] ?? '', " \t<>");
            $spectrum += $frequency > 0 ? ['frequency_mhz' => round($frequency, 2)] : [];
            $spectrum += $solvent !== '' ? ['solvent' => \core_text::substr($solvent, 0, 100)] : [];
        }
        [$positions, $heights, $ispeaks] = $this->read_table();
        if (!$positions || count($positions) !== count($heights)) {
            throw new spectrum_exception('data');
        }
        $positions = $this->convert($positions, $type);
        // Damaged files can have numbers that are too large.
        if (array_filter([$frequency ?? 0, ...$positions, ...$heights], static fn(float $value): bool => !is_finite($value))) {
            throw new spectrum_exception('data');
        }
        if ($ispeaks || $type === spectrum_type::MASS) {
            return $spectrum + ['peaks' => $this->list_peaks($positions, $heights, $type)];
        }
        $trace = trace::from_points($positions, $heights) ?? throw new spectrum_exception('data');
        $found = peak_picker::find($positions, $heights, $type->get_peak_distance());
        $found = array_map(static fn(float $position): array => ['position' => $position], $found);
        return $spectrum + ['peaks' => self::name_peaks($found, $type), 'trace' => $trace->to_data()];
    }

    /**
     * Kind of the spectrum.
     *
     * @return spectrum_type
     * @throws spectrum_exception If it is another one.
     */
    private function get_type(): spectrum_type {
        $text = strtoupper($this->records['DATATYPE'] ?? '');
        $nucleus = strtoupper(preg_replace('~[^0-9A-Za-z]~', '', $this->records['.OBSERVENUCLEUS'] ?? ''));
        $isnmr = str_contains($text, 'NMR') && !str_contains($text, 'FID');
        return match (true) {
            str_contains($text, 'INFRARED') => spectrum_type::INFRARED,
            str_contains($text, 'MASS') => spectrum_type::MASS,
            $isnmr && in_array($nucleus, ['1H', 'H1'], true) => spectrum_type::PROTON,
            $isnmr && in_array($nucleus, ['13C', 'C13'], true) => spectrum_type::CARBON,
            default => throw new spectrum_exception('type', trim("$text $nucleus")),
        };
    }

    /**
     * A number of a record.
     *
     * @param string $name Name of the record.
     * @param float $default Value if there is none.
     * @return float
     */
    private function get_number(string $name, float $default = 0.0): float {
        return asdf_decoder::read_numbers($this->records[$name] ?? '')[0] ?? $default;
    }

    /**
     * Read the table with the data.
     *
     * @return array Positions, heights and whether they are single peaks.
     * @throws spectrum_exception If it cannot be read.
     */
    private function read_table(): array {
        $name = array_key_first(array_intersect_key(array_flip(self::TABLES), $this->records));
        [$form, $table] = preg_split('~\R~', $this->records[$name], 2) + [1 => ''];
        $form = strtoupper(preg_replace('~\s~', '', $form));
        $columns = $name === 'DATATABLE' ? $this->read_columns() : [
            'factors' => [$this->get_number('XFACTOR', 1.0), $this->get_number('YFACTOR', 1.0)],
            'ends' => [$this->get_number('FIRSTX', NAN), $this->get_number('LASTX', NAN)],
        ];
        [$xfactor, $yfactor] = $columns['factors'];
        if (str_contains($form, 'X++')) {
            $heights = asdf_decoder::decode($table);
            [$first, $last] = $columns['ends'];
            if (count($heights) < 2 || is_nan($first) || is_nan($last)) {
                throw new spectrum_exception('data');
            }
            $step = ($last - $first) / (count($heights) - 1);
            $positions = array_map(static fn(int $index): float => $first + $index * $step, array_keys($heights));
            return [$positions, array_map(static fn(float $height): float => $height * $yfactor, $heights), false];
        }
        if (!str_contains($form, 'XY')) {
            throw new spectrum_exception('data');
        }
        return [...$this->read_pairs($table, $form, $xfactor, $yfactor), str_starts_with($name, 'PEAK')];
    }

    /**
     * Read a table with pairs of position and height.
     *
     * @param string $table Lines.
     * @param string $form Form of the table, such as (XY..XY) or (XYM).
     * @param float $xfactor Factor of the positions.
     * @param float $yfactor Factor of the heights.
     * @return array Positions and heights.
     */
    private function read_pairs(string $table, string $form, float $xfactor, float $yfactor): array {
        if (!str_contains($form, 'XY..XY')) {
            // Entries in brackets can have texts and widths after the pair.
            preg_match_all('~\(\s*([^(),]+,[^(),]+)~', $table, $matches);
            $table = implode("\n", $matches[1]);
        }
        $positions = $heights = [];
        foreach (array_chunk(asdf_decoder::read_numbers($table), 2) as $pair) {
            if (count($pair) === 2 && count($positions) < asdf_decoder::MAX_VALUES) {
                $positions[] = $pair[0] * $xfactor;
                $heights[] = $pair[1] * $yfactor;
            }
        }
        return [$positions, $heights];
    }

    /**
     * Factors and ends of a table whose columns are described in lists, as instruments write NMR spectra.
     *
     * @return array
     * @throws spectrum_exception If a column is missing.
     */
    private function read_columns(): array {
        $list = fn(string $name): array => array_map('trim', explode(',', strtoupper($this->records[$name] ?? '')));
        $symbols = $list('SYMBOL');
        $place = array_search('X', $symbols, true);
        $height = array_search('R', $symbols, true);
        $height = $height === false ? array_search('Y', $symbols, true) : $height;
        if ($place === false || $height === false) {
            throw new spectrum_exception('data');
        }
        $this->records['XUNITS'] ??= $list('UNITS')[$place] ?? '';
        [$factors, $first, $last] = [$list('FACTOR'), $list('FIRST'), $list('LAST')];
        $read = static fn(array $values, int $index, float $default): float =>
            asdf_decoder::read_numbers($values[$index] ?? '')[0] ?? $default;
        return [
            'factors' => [$read($factors, $place, 1.0), $read($factors, $height, 1.0)],
            'ends' => [$read($first, $place, NAN), $read($last, $place, NAN)],
        ];
    }

    /**
     * Convert positions into the unit of the spectrum.
     *
     * @param float[] $positions Positions.
     * @param spectrum_type $type Kind of the spectrum.
     * @return float[]
     * @throws spectrum_exception If the unit is not known.
     */
    private function convert(array $positions, spectrum_type $type): array {
        $unit = strtoupper(trim($this->records['XUNITS'] ?? ''));
        if ($type === spectrum_type::INFRARED && str_starts_with($unit, 'MICROM')) {
            $positions = array_map(static fn(float $value): float => $value > 0 ? 10000 / $value : 0.0, $positions);
        } else if ($unit === 'HZ' && $type !== spectrum_type::MASS) {
            $frequency = $this->get_number('.OBSERVEFREQUENCY');
            if ($frequency <= 0) {
                throw new spectrum_exception('frequency');
            }
            $positions = array_map(static fn(float $value): float => $value / $frequency, $positions);
            $positions = $this->use_reference($positions);
        }
        [$min, $max] = $type->get_limits();
        if (min($positions) < $min && $type !== spectrum_type::MASS || max($positions) > $max) {
            throw new spectrum_exception('data');
        }
        return $positions;
    }

    /**
     * Shift an NMR spectrum if the file tells the shift of one of its points.
     *
     * @param float[] $positions Positions in ppm.
     * @return float[]
     */
    private function use_reference(array $positions): array {
        // The record holds the method, the substance, the number of the point and its shift.
        $parts = array_map('trim', explode(',', trim($this->records['.SHIFTREFERENCE'] ?? '', " \t()")));
        if (count($parts) !== 4 || !is_numeric($parts[2]) || !is_numeric($parts[3])) {
            return $positions;
        }
        $point = (int)$parts[2] - 1;
        if (!isset($positions[$point])) {
            return $positions;
        }
        $shift = (float)$parts[3] - $positions[$point];
        return array_map(static fn(float $value): float => $value + $shift, $positions);
    }

    /**
     * Peaks of a table, the highest ones if there are many.
     *
     * @param float[] $positions Positions.
     * @param float[] $heights Heights.
     * @param spectrum_type $type Kind of the spectrum.
     * @return array[]
     * @throws spectrum_exception If there are none.
     */
    private function list_peaks(array $positions, array $heights, spectrum_type $type): array {
        $highest = max($heights);
        if ($highest <= 0) {
            throw new spectrum_exception('data');
        }
        arsort($heights);
        $peaks = [];
        foreach (array_slice($heights, 0, self::MAX_PEAKS, true) as $index => $height) {
            $share = round(100 * $height / $highest, 1);
            if ($share >= 0.5 && $positions[$index] >= $type->get_limits()[0]) {
                $peaks[] = ['position' => $positions[$index], 'intensity' => $share];
            }
        }
        return self::name_peaks($peaks, $type);
    }

    /**
     * Entries for peaks in the order of the axis.
     *
     * @param array[] $peaks Peaks with a position and possibly an intensity.
     * @param spectrum_type $type Kind of the spectrum.
     * @return array[]
     */
    private static function name_peaks(array $peaks, spectrum_type $type): array {
        $sign = $type->is_reversed() ? -1 : 1;
        usort($peaks, static fn(array $one, array $other): int => $sign * ($one['position'] <=> $other['position']));
        $entries = [];
        foreach ($peaks as $index => $peak) {
            $peak['position'] = (float)$type->format_position($peak['position']);
            $entries[] = ['peak_id' => 'p' . ($index + 1)] + $peak;
        }
        return $entries;
    }
}
