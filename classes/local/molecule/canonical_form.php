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

namespace qtype_unichem\local\molecule;

/**
 * Description of a molecule that does not depend on the order of its atoms.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class canonical_form {
    /**
     * Constructor.
     *
     * @param string $key Equal for the same molecules and different for others.
     * @param string $smiles Canonical SMILES, for showing and storing. Compare the keys, not the SMILES.
     * @param int $stereocount Number of stereocentres and double bonds with a configuration.
     */
    public function __construct(
        /** @var string Equal for the same molecules and different for others. */
        public readonly string $key,
        /** @var string Canonical SMILES. */
        public readonly string $smiles,
        /** @var int Number of stereocentres and double bonds with a configuration. */
        public readonly int $stereocount,
    ) {
    }
}
