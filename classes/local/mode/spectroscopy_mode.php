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

use qtype_unichem\local\molecule\similarity;

/**
 * Assigning peaks, finding a structure from its spectra, and titration curves.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class spectroscopy_mode extends parts_mode {
    /** @var array<string, class-string<part_base>> Parts by their key in the definition. */
    protected const PARTS = [
        'spectra' => spectra_part::class, 'titration' => titration_part::class, 'ice_table_cells' => cells_part::class,
        'drawing' => drawing_part::class,
    ];

    #[\Override]
    public static function validate(array $definition): array {
        $errors = parent::validate($definition);
        if ($errors || !isset($definition['spectra'], $definition['drawing'])) {
            return $errors;
        }
        foreach ($definition['spectra'] as $index => $spectrum) {
            foreach (isset($spectrum['structure']) ? $definition['drawing']['structures'] : [] as $right) {
                $shown = structure_judge::read_molecule($spectrum['structure']);
                if (similarity::compare(structure_judge::read_molecule($right), $shown) === similarity::SAME) {
                    return [get_string('errorspectrumreveals', 'qtype_unichem', $index + 1)];
                }
            }
        }
        return [];
    }
}
