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
use qtype_unichem\local\spectrum\spectrum_type;
use qtype_unichem\local\spectrum\trace;

/**
 * Checks a spectrum in the definition.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class spectrum_validator {
    /**
     * Check an entry.
     *
     * @param mixed $data Entry.
     * @return string Problem; empty if there is none.
     */
    public static function validate(mixed $data): string {
        if (!is_array($data) || array_diff(array_keys($data), spectrum::KEYS)) {
            return get_string('errorspectrumkeys', 'qtype_unichem', implode(', ', spectrum::KEYS));
        }
        $type = is_string($data['type'] ?? null) ? spectrum_type::tryFrom($data['type']) : null;
        if ($type === null) {
            return get_string('errorspectrumtype', 'qtype_unichem', implode(', ', array_column(spectrum_type::cases(), 'value')));
        }
        $frequency = $data['frequency_mhz'] ?? 400;
        $texts = array_filter(
            ['name', 'solvent', 'molecular_formula'],
            static fn(string $key): bool => !part_base::is_text($data[$key] ?? '')
        );
        if ($texts || (!is_int($frequency) && !is_float($frequency)) || $frequency < 1 || $frequency > 2000) {
            return get_string('errorspectrumvalues', 'qtype_unichem');
        }
        if (isset($data['trace']) && !trace::from_data($data['trace'])) {
            return get_string('errorspectrumtrace', 'qtype_unichem');
        }
        $error = isset($data['structure']) ? structure_judge::validate_list([$data['structure']]) : '';
        return $error ?: self::validate_peaks($data, $type);
    }

    /**
     * Check the peaks.
     *
     * @param array $data Entry whose other properties are valid.
     * @param spectrum_type $type Kind of the spectrum.
     * @return string Problem; empty if there is none.
     */
    private static function validate_peaks(array $data, spectrum_type $type): string {
        $peaks = $data['peaks'] ?? [];
        $islist = is_array($peaks) && array_is_list($peaks) && count($peaks) <= spectrum::MAX_PEAKS;
        if (!$islist || (!$peaks && !isset($data['trace']))) {
            return get_string('errorpeaks', 'qtype_unichem', spectrum::MAX_PEAKS);
        }
        $picker = null;
        if (isset($data['structure'])) {
            $drawing = structure_judge::read_drawing($data['structure']);
            if (count($drawing->atoms) > spectrum::MAX_ATOMS) {
                return get_string('errormoleculetoolarge', 'qtype_unichem', spectrum::MAX_ATOMS);
            }
            $picker = new atom_picker($drawing);
        }
        $ids = [];
        foreach ($peaks as $index => $peak) {
            $error = peak::validate($peak, $type, $picker);
            if ($error !== '') {
                $name = is_array($peak) && is_string($peak['peak_id'] ?? null) ? $peak['peak_id'] : (string)($index + 1);
                return get_string($error, 'qtype_unichem', $name);
            }
            $ids[] = strtolower($peak['peak_id']);
        }
        return count($ids) === count(array_unique($ids)) ? '' : get_string('errorpeakduplicate', 'qtype_unichem');
    }
}
