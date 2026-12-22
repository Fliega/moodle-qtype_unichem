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

namespace qtype_unichem\local\mode;

use qtype_unichem\local\molecule\drawing;
use qtype_unichem\local\molecule\molecule_exception;
use qtype_unichem\local\spectrum\atom_picker;
use qtype_unichem\local\spectrum\spectrum_type;
use qtype_unichem\local\spectrum\trace;

/**
 * One spectrum of a task, with its peaks and possibly the structure whose atoms they belong to.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class spectrum {
    /** @var int Largest number of peaks. */
    public const MAX_PEAKS = 60;

    /** @var int Largest number of atoms in the structure. */
    public const MAX_ATOMS = 60;

    /** @var string[] Allowed keys in the definition. */
    public const KEYS = [
        'type', 'name', 'frequency_mhz', 'solvent', 'molecular_formula', 'structure', 'peaks', 'trace',
    ];

    /** @var int[] Largest width and height of the picture of the structure. */
    private const STRUCTURE_SIZE = [500, 300];

    /** @var peak[] Peaks from left to right. */
    private readonly array $peaks;

    /** @var atom_picker|null Atoms of the structure once they were needed. */
    private ?atom_picker $picker = null;

    /**
     * Constructor.
     *
     * @param array $data Entry in the definition that passed {@see spectrum_validator::validate()}.
     * @param int $number Number of the spectrum, from 1.
     * @param settings $settings Grading settings.
     */
    public function __construct(
        /** @var array Entry in the definition. */
        private readonly array $data,
        /** @var int Number of the spectrum. */
        private readonly int $number,
        /** @var settings Grading settings. */
        private readonly settings $settings,
    ) {
        $type = $this->get_type();
        $peaks = array_map(static fn(array $peak): peak => new peak($peak, $type, $number), $data['peaks'] ?? []);
        $sign = $type->is_reversed() ? -1 : 1;
        usort($peaks, static fn(peak $one, peak $other): int => $sign * ($one->get_position() <=> $other->get_position()));
        $this->peaks = $peaks;
    }

    /**
     * Kind of the spectrum.
     *
     * @return spectrum_type
     */
    private function get_type(): spectrum_type {
        return spectrum_type::from($this->data['type']);
    }

    /**
     * Peaks that students assign, by their letters.
     *
     * @return array<string, peak>
     */
    public function get_asked(): array {
        $asked = [];
        $letter = 'A';
        foreach ($this->peaks as $peak) {
            if ($peak->is_asked()) {
                $asked[$letter] = $peak;
                $letter++;
            }
        }
        return $asked;
    }

    /**
     * Drawing of the structure.
     *
     * @return drawing|null Null if there is none.
     */
    private function get_drawing(): ?drawing {
        return isset($this->data['structure']) ? structure_judge::read_drawing($this->data['structure']) : null;
    }

    /**
     * Atoms of the structure. Only for spectra with peaks to assign.
     *
     * @return atom_picker
     */
    public function get_picker(): atom_picker {
        return $this->picker ??= new atom_picker($this->get_drawing());
    }

    /**
     * Name of a peak for students.
     *
     * @param string $letter Letter in the picture.
     * @param peak $peak Peak.
     * @return string
     */
    public function get_label(string $letter, peak $peak): string {
        return get_string('peaklabel', 'qtype_unichem', [
            'spectrum' => $this->get_type()->get_name(),
            'letter' => $letter,
            'position' => $this->get_type()->describe_position($peak->get_position()),
        ]);
    }

    /**
     * Grade the atoms of a peak.
     *
     * @param string $letter Letter in the picture.
     * @param peak $peak Peak.
     * @param string $answer Answer.
     * @return item_result
     */
    public function grade(string $letter, peak $peak, string $answer): item_result {
        [$verdict, $fraction] = $answer === '' ? [verdict::BLANK, 0.0] : $this->judge($peak, $answer);
        return new item_result(
            $peak->get_id(),
            $this->get_label($letter, $peak),
            $peak->get_weight(),
            $fraction,
            $answer !== '',
            $verdict->value,
            $verdict->description(),
            $answer
        );
    }

    /**
     * Compare an answer with the right atoms.
     *
     * @param peak $peak Peak.
     * @param string $answer Answer.
     * @return array Verdict and fraction.
     */
    private function judge(peak $peak, string $answer): array {
        $picker = $this->get_picker();
        $chosen = $picker->parse($answer);
        if ($chosen === null) {
            return [verdict::NOATOMS, 0.0];
        }
        try {
            $fraction = $this->get_type()->is_joint()
                ? (float)($picker->describe($peak->get_atoms()) === $picker->describe($chosen))
                : $picker->compare_each($peak->get_atoms(), $chosen);
        } catch (molecule_exception $e) {
            return [verdict::UNUSABLE, 0.0];
        }
        return [match ($fraction) {
            1.0 => verdict::CORRECT,
            0.0 => verdict::ATOMS,
            default => verdict::PARTIAL,
        }, $fraction];
    }

    /**
     * Data for showing the spectrum, without the key.
     *
     * @return array
     */
    public function export_task(): array {
        $type = $this->get_type();
        $rows = $labels = [];
        $letters = [];
        foreach ($this->get_asked() as $letter => $peak) {
            $letters[$peak->get_id()] = $letter;
        }
        foreach ($this->peaks as $peak) {
            $row = $peak->export($letters[$peak->get_id()] ?? '');
            $rows[] = $row + (isset($row['field']) ? ['label' => $this->get_label($row['letter'], $peak)] : []);
            $labels[] = ['x' => $row['x'], 'text' => $row['letter'], 'area' => $row['integration']];
        }
        [$width, $height] = self::STRUCTURE_SIZE;
        return [
            'title' => $this->get_title(),
            'name' => trim($this->data['name'] ?? ''),
            'formula' => trim($this->data['molecular_formula'] ?? ''),
            'unit' => $type->get_unit(),
            'typename' => $type->get_name(),
            'help' => $letters ? get_string('assign' . strtolower($type->name), 'qtype_unichem') : '',
            'plot' => $this->export_plot() + ['labels' => $labels],
            'structure' => $this->get_drawing()?->to_json() ?? '',
            'width' => min($width, $this->settings->canvaswidth),
            'height' => min($height, $this->settings->canvasheight),
            'peaks' => $rows,
        ];
    }

    /**
     * Kind of the spectrum with its conditions.
     *
     * @return string
     */
    private function get_title(): string {
        $frequency = isset($this->data['frequency_mhz']) ? $this->data['frequency_mhz'] . ' MHz' : '';
        $conditions = array_filter([$frequency, trim($this->data['solvent'] ?? '')], static fn(string $one): bool => $one !== '');
        return $this->get_type()->get_name() . ($conditions ? ' (' . implode(', ', $conditions) . ')' : '');
    }

    /**
     * The picture of the spectrum: its axis and either the measured curve or lines.
     *
     * @return array
     */
    private function export_plot(): array {
        $type = $this->get_type();
        $trace = trace::from_data($this->data['trace'] ?? null);
        if ($trace) {
            $axis = $type->is_reversed() ? [$trace->to, $trace->from] : [$trace->from, $trace->to];
            return ['kind' => 'trace', 'axis' => $axis, 'trace' => $trace->to_data(), 'lines' => []];
        }
        $frequency = isset($this->data['frequency_mhz']) ? (float)$this->data['frequency_mhz'] : null;
        $lines = array_merge([], ...array_map(static fn(peak $peak): array => $peak->get_lines($frequency), $this->peaks));
        $kind = match ($type) {
            spectrum_type::INFRARED => 'bands',
            spectrum_type::MASS => 'sticks',
            default => 'lines',
        };
        return ['kind' => $kind, 'axis' => $this->get_axis(), 'lines' => $lines];
    }

    /**
     * Ends of the axis with room for all peaks.
     *
     * @return float[]
     */
    private function get_axis(): array {
        $type = $this->get_type();
        [$left, $right] = $type->get_axis();
        $positions = array_map(static fn(peak $peak): float => $peak->get_position(), $this->peaks);
        $room = abs($right - $left) / 20;
        return $type->is_reversed()
            ? [max($left, max($positions) + $room), min($right, max(min($positions) - $room, $type->get_limits()[0]))]
            : [$left, max($right, round(max($positions) * 1.08))];
    }
}
