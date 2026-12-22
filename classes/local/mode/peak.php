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

use qtype_unichem\local\spectrum\atom_picker;
use qtype_unichem\local\spectrum\multiplicity;
use qtype_unichem\local\spectrum\spectrum_type;

/**
 * One peak or signal of a spectrum. Students assign it to atoms if the key names some.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class peak {
    /** @var string[] Allowed keys in the definition. */
    private const KEYS = [
        'peak_id', 'position', 'multiplicity', 'j_hz', 'integration', 'intensity', 'atoms', 'weight', 'feedback',
    ];

    /** @var float Height of a peak in percent if none is given. */
    private const INTENSITY = 80.0;

    /** @var float Frequency of the spectrometer in MHz if none is given. */
    private const FREQUENCY = 400.0;

    /** @var int How many times wider a broad signal is. */
    private const BROADENING = 25;

    /**
     * Constructor.
     *
     * @param array $data Entry in the definition that passed {@see peak::validate()}.
     * @param spectrum_type $type Kind of the spectrum.
     * @param int $spectrum Number of the spectrum, from 1.
     */
    public function __construct(
        /** @var array Entry in the definition. */
        private readonly array $data,
        /** @var spectrum_type Kind of the spectrum. */
        private readonly spectrum_type $type,
        /** @var int Number of the spectrum. */
        private readonly int $spectrum,
    ) {
    }

    /**
     * Check an entry.
     *
     * @param mixed $data Entry.
     * @param spectrum_type $type Kind of the spectrum.
     * @param atom_picker|null $picker Atoms of the structure, null if there is none.
     * @return string Name of the language string of the problem; empty if there is none.
     */
    public static function validate(mixed $data, spectrum_type $type, ?atom_picker $picker): string {
        $id = is_array($data) ? $data['peak_id'] ?? null : null;
        if (!is_string($id) || !preg_match('~^[A-Za-z][A-Za-z0-9_]{0,19}$~D', $id)) {
            return 'errorpeakid';
        }
        if (array_diff(array_keys($data), self::KEYS)) {
            return 'errorpeakkeys';
        }
        [$min, $max] = $type->get_limits();
        if (!self::is_number($data['position'] ?? null, $min, $max)) {
            return 'errorpeakposition';
        }
        $isplain = self::is_number($data['intensity'] ?? 1, 0, 100) && self::is_number($data['integration'] ?? 1, 0, 1000)
            && part_base::is_weight($data['weight'] ?? 1) && part_base::is_text($data['feedback'] ?? '');
        if (!$isplain) {
            return 'errorpeakvalues';
        }
        if (!self::is_splitting($data, $type)) {
            return 'errorpeaksplitting';
        }
        return isset($data['atoms']) && !self::are_atoms($data['atoms'], $type, $picker) ? 'errorpeakatoms' : '';
    }

    /**
     * Whether a value is a number in a range.
     *
     * @param mixed $value Value.
     * @param float $min Smallest value.
     * @param float $max Largest value.
     * @return bool
     */
    private static function is_number(mixed $value, float $min, float $max): bool {
        return (is_int($value) || is_float($value)) && $value >= $min && $value <= $max;
    }

    /**
     * Whether multiplicity, coupling constants and integration fit together.
     *
     * @param array $data Entry.
     * @param spectrum_type $type Kind of the spectrum.
     * @return bool
     */
    private static function is_splitting(array $data, spectrum_type $type): bool {
        if ($type !== spectrum_type::PROTON) {
            return !array_intersect(['multiplicity', 'j_hz', 'integration'], array_keys($data));
        }
        $multiplicity = $data['multiplicity'] ?? 's';
        $multiplicity = is_string($multiplicity) ? multiplicity::parse($multiplicity) : null;
        $couplings = is_array($data['j_hz'] ?? null) ? $data['j_hz'] : [$data['j_hz'] ?? 0];
        $invalid = array_filter($couplings, static fn(mixed $coupling): bool => !self::is_number($coupling, 0, 1000));
        if ($multiplicity === null || $invalid) {
            return false;
        }
        $couplings = array_filter($couplings);
        return !$couplings || count($couplings) === $multiplicity->count_couplings();
    }

    /**
     * Whether a value is a list of atoms that can cause the peak.
     *
     * @param mixed $atoms Value.
     * @param spectrum_type $type Kind of the spectrum.
     * @param atom_picker|null $picker Atoms of the structure.
     * @return bool
     */
    private static function are_atoms(mixed $atoms, spectrum_type $type, ?atom_picker $picker): bool {
        if (!is_array($atoms) || !$atoms || !array_is_list($atoms) || $picker === null) {
            return false;
        }
        foreach ($atoms as $number) {
            $atom = is_int($number) ? $picker->get_atom($number) : null;
            $fits = $atom !== null && match ($type) {
                spectrum_type::PROTON => $atom->hydrogens > 0 || $atom->number === 1,
                spectrum_type::CARBON => $atom->number === 6,
                default => true,
            };
            if (!$fits) {
                return false;
            }
        }
        return true;
    }

    /**
     * Id of the item. Ids of cells start with a letter.
     *
     * @return string
     */
    public function get_id(): string {
        return '_pk' . $this->spectrum . '_' . $this->data['peak_id'];
    }

    /**
     * Name of the answer field.
     *
     * @return string
     */
    public function get_field(): string {
        return 'pk' . $this->spectrum . '_' . $this->data['peak_id'];
    }

    /**
     * Whether students assign the peak.
     *
     * @return bool
     */
    public function is_asked(): bool {
        return isset($this->data['atoms']);
    }

    /**
     * Right atoms.
     *
     * @return int[] Numbers in the structure.
     */
    public function get_atoms(): array {
        return $this->data['atoms'] ?? [];
    }

    /**
     * Place on the axis.
     *
     * @return float
     */
    public function get_position(): float {
        return (float)$this->data['position'];
    }

    /**
     * Weight relative to the other items.
     *
     * @return float
     */
    public function get_weight(): float {
        return (float)($this->data['weight'] ?? 1);
    }

    /**
     * Feedback of the author for answers that are not right.
     *
     * @return string
     */
    public function get_feedback(): string {
        return $this->data['feedback'] ?? '';
    }

    /**
     * Height relative to the other peaks.
     *
     * @return float
     */
    public function get_height(): float {
        return (float)($this->data[$this->type === spectrum_type::PROTON ? 'integration' : 'intensity'] ?? match ($this->type) {
            spectrum_type::PROTON => 1.0,
            default => self::INTENSITY,
        });
    }

    /**
     * Multiplicity of a proton signal.
     *
     * @return multiplicity|null Null if it is not given.
     */
    private function get_multiplicity(): ?multiplicity {
        return isset($this->data['multiplicity']) ? multiplicity::parse($this->data['multiplicity']) : null;
    }

    /**
     * Coupling constants that are not 0.
     *
     * @return float[]
     */
    private function get_couplings(): array {
        return array_values(array_map('floatval', array_filter((array)($this->data['j_hz'] ?? []))));
    }

    /**
     * Lines that make up the peak.
     *
     * @param float|null $frequency Frequency of the spectrometer in MHz, null if it is not known.
     * @return array[] Position, height and half of the width at half of the height.
     */
    public function get_lines(?float $frequency): array {
        $width = $this->type->get_peak_width();
        if ($this->type !== spectrum_type::PROTON) {
            return [[$this->get_position(), $this->get_height(), $width]];
        }
        $multiplicity = $this->get_multiplicity() ?? multiplicity::parse('s');
        $width *= $multiplicity->broad ? self::BROADENING : 1;
        $height = $this->get_height() * ($multiplicity->broad ? 0.3 : 1);
        return array_map(fn(array $line): array => [
            round($this->get_position() + $line[0] / ($frequency ?? self::FREQUENCY), 5), round($height * $line[1], 5), $width,
        ], $multiplicity->get_lines($this->get_couplings()));
    }

    /**
     * What students may know about the peak.
     *
     * @param string $letter Letter in the picture, empty if the peak is not asked for.
     * @return array
     */
    public function export(string $letter): array {
        $couplings = array_map('strval', $this->get_couplings());
        $data = [
            'letter' => $letter,
            'x' => $this->get_position(),
            'position' => $this->type->format_position($this->get_position()),
            'multiplicity' => ($this->get_multiplicity()?->code ?? '')
                . ($couplings ? ', J = ' . implode('; ', $couplings) . ' Hz' : ''),
            'integration' => isset($this->data['integration']) ? (string)$this->data['integration'] : '',
            'intensity' => isset($this->data['intensity']) ? (string)$this->data['intensity'] : '',
        ];
        return $this->is_asked() ? $data + ['field' => $this->get_field(), 'id' => $this->get_id()] : $data;
    }
}
