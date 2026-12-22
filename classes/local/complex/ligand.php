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

namespace qtype_unichem\local\complex;

/**
 * A ligand with its donor atoms.
 *
 * What sits at a position is written as a text: the name of the ligand, for a chelate followed by a letter that tells several of
 * them apart, and by the donor atom if its donor atoms differ. Examples: Cl^-, en a, gly b N.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class ligand {
    /** @var string Names of ligands. */
    private const NAME = '~^[A-Za-z0-9()\[\]\'^+\-]{1,30}$~D';

    /** @var string Names of donor atoms. */
    private const DONOR = '~^[A-Za-z][A-Za-z0-9\']{0,7}$~D';

    /** @var int Largest number of donor atoms. */
    private const MAX_DONORS = 3;

    /**
     * Constructor.
     *
     * @param string $name Name.
     * @param string[] $donors Donor atoms in the order in which they are connected, empty if there is only one.
     */
    private function __construct(
        /** @var string Name. */
        public readonly string $name,
        /** @var string[] Donor atoms of a chelate. */
        public readonly array $donors,
    ) {
    }

    /**
     * Read a ligand of the definition.
     *
     * @param mixed $data Name, or for chelates an array with name and donors.
     * @return self|null Null if it is not valid.
     */
    public static function from_data(mixed $data): ?self {
        $data = is_string($data) ? ['name' => $data] : $data;
        if (!is_array($data) || array_diff(array_keys($data), ['name', 'donors'])) {
            return null;
        }
        [$name, $donors] = [$data['name'] ?? null, $data['donors'] ?? []];
        if (!is_string($name) || !preg_match(self::NAME, $name) || !is_array($donors) || !array_is_list($donors)) {
            return null;
        }
        $valid = array_filter($donors, static fn(mixed $one): bool => is_string($one) && preg_match(self::DONOR, $one));
        $isallowed = !isset($data['donors']) || (count($donors) >= 2 && count($donors) <= self::MAX_DONORS);
        return $valid === $donors && $isallowed ? new self($name, $donors) : null;
    }

    /**
     * Everything that can be put at a position.
     *
     * @param int $sites Number of positions.
     * @return string[]
     */
    public function get_tokens(int $sites): array {
        if (!$this->donors) {
            return [$this->name];
        }
        $tokens = [];
        $donors = array_unique($this->donors);
        for ($index = 0; $index < intdiv($sites, count($this->donors)); $index++) {
            foreach ($donors as $donor) {
                $tokens[] = $this->name . ' ' . chr(ord('a') + $index) . (count($donors) > 1 ? " $donor" : '');
            }
        }
        return $tokens;
    }

    /**
     * Whether one chelate can reach its positions.
     *
     * All donor atoms must be bound, and neighbouring ones not on opposite sides of the metal.
     *
     * @param string[] $tokens What sits at these positions, by index of the position.
     * @param geometry $geometry Geometry.
     * @return bool
     */
    public function fits(array $tokens, geometry $geometry): bool {
        $donors = array_map(fn(string $token): string => explode(' ', $token)[2] ?? $this->donors[0], $tokens);
        [$found, $wanted] = [array_values($donors), $this->donors];
        sort($found);
        sort($wanted);
        return $found === $wanted && $this->can_connect($donors, 0, null, $geometry);
    }

    /**
     * Whether the donor atoms can be reached one after the other.
     *
     * @param string[] $left Donor atoms that are left, by index of the position.
     * @param int $next Index of the next donor atom of the ligand.
     * @param int|null $last Position of the donor atom before.
     * @param geometry $geometry Geometry.
     * @return bool
     */
    private function can_connect(array $left, int $next, ?int $last, geometry $geometry): bool {
        if (!$left) {
            return true;
        }
        foreach (array_keys($left, $this->donors[$next], true) as $site) {
            $isnear = $last === null || !$geometry->are_opposite($last, $site);
            if ($isnear && $this->can_connect(array_diff_key($left, [$site => 0]), $next + 1, $site, $geometry)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Text for students.
     *
     * @param string $token What sits at a position.
     * @return string Such as gly (b) N.
     */
    public static function describe(string $token): string {
        $parts = explode(' ', $token);
        if (isset($parts[1])) {
            $parts[1] = "($parts[1])";
        }
        return implode(' ', $parts);
    }
}
