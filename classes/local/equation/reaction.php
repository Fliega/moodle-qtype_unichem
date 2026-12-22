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

namespace qtype_unichem\local\equation;

/**
 * An equation without coefficients, with the species that students may add to either side.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class reaction {
    /** @var array<string, string[]> Species that can be added to either side, by medium. */
    public const MEDIA = [
        'none' => [],
        'acidic' => ['proton' => 'H^+', 'water' => 'H2O'],
        'basic' => ['hydroxide' => 'OH^-', 'water' => 'H2O'],
    ];

    /** @var int Longest equation. */
    private const MAX_LENGTH = 1000;

    /** @var int Largest number of species in an equation. */
    private const MAX_SPECIES = 20;

    /**
     * Constructor.
     *
     * @param species[] $left Species on the left.
     * @param species[] $right Species on the right.
     * @param species[] $either Species that students may add to either side, by name.
     * @param string $arrow Arrow as it was written.
     */
    private function __construct(
        /** @var species[] Species on the left. */
        public readonly array $left,
        /** @var species[] Species on the right. */
        public readonly array $right,
        /** @var array<string, species> Species that students may add to either side. */
        public readonly array $either,
        /** @var string Arrow as it was written. */
        public readonly string $arrow,
    ) {
    }

    /**
     * Read an equation.
     *
     * @param string $text Equation such as MnO4^- + Fe^2+ -> Mn^2+ + Fe^3+.
     * @param string $medium Key of {@see reaction::MEDIA}.
     * @return self
     * @throws \moodle_exception If it cannot be read.
     */
    public static function parse(string $text, string $medium = 'none'): self {
        $sides = preg_split('~\s+(<=>|->|=>)\s+~', trim($text), -1, PREG_SPLIT_DELIM_CAPTURE);
        if (strlen($text) > self::MAX_LENGTH || count($sides) !== 3) {
            throw new equation_exception('arrow');
        }
        $left = self::parse_side($sides[0]);
        $right = self::parse_side($sides[2]);
        if (count($left) + count($right) > self::MAX_SPECIES) {
            throw new equation_exception('toolarge', (string)self::MAX_SPECIES);
        }
        $either = [];
        foreach (self::MEDIA[$medium] as $name => $formula) {
            $species = species::parse($formula);
            // A species of the medium that the author wrote has its place already.
            if (!array_filter([...$left, ...$right], static fn(species $other): bool => $species->equals($other))) {
                $either[$name] = $species;
            }
        }
        return new self($left, $right, $either, $sides[1]);
    }

    /**
     * Read one side.
     *
     * @param string $text Species separated by plus signs with spaces around them.
     * @return species[]
     */
    private static function parse_side(string $text): array {
        $side = [];
        foreach (preg_split('~\s+\+\s+~', trim($text)) as $part) {
            if (preg_match('~^\d~', $part)) {
                throw new equation_exception('coefficient', $part);
            }
            $side[] = species::parse($part);
        }
        return $side;
    }

    /**
     * Smallest whole coefficients.
     *
     * @return int[][] Coefficients by left, right and either. In either, a species on the right has a negative one.
     * @throws equation_exception If there are none, or more than one solution.
     */
    public function balance(): array {
        $signs = [...array_fill(0, count($this->left), 1), ...array_fill(0, count($this->right), -1)];
        $all = [...$this->left, ...$this->right, ...array_values($this->either)];
        $solution = balancer::solve(self::get_matrix($all));
        $either = array_slice($solution, count($signs));
        $fixed = array_slice($solution, 0, count($signs));
        $fixed = array_map(static fn(int $sign, int $value): int => $sign * $value, $signs, $fixed);
        if (max($fixed) < 0) {
            $fixed = array_map(static fn(int $value): int => -$value, $fixed);
            $either = array_map(static fn(int $value): int => -$value, $either);
        }
        if (min($fixed) <= 0) {
            throw new equation_exception('impossible');
        }
        return [
            'left' => array_slice($fixed, 0, count($this->left)),
            'right' => array_slice($fixed, count($this->left)),
            'either' => array_combine(array_keys($this->either), $either),
        ];
    }

    /**
     * Elements that differ between both sides.
     *
     * @param species[] $species Species.
     * @param int[] $net Coefficients, negative on the right.
     * @return string[] Symbols, and an empty text for the charge.
     */
    public static function get_differences(array $species, array $net): array {
        $differences = [];
        foreach (self::get_matrix($species) as $name => $row) {
            if (array_sum(array_map(static fn(int $count, int $value): int => $count * $value, $row, $net)) !== 0) {
                $differences[] = (string)$name;
            }
        }
        return $differences;
    }

    /**
     * Atoms and charges of species.
     *
     * @param species[] $species Species.
     * @return int[][] One row for each element and one for the charge, which has an empty name.
     */
    private static function get_matrix(array $species): array {
        $matrix = [];
        foreach ($species as $one) {
            $matrix += array_fill_keys(array_keys($one->atoms), []);
        }
        foreach (array_keys($matrix) as $symbol) {
            $matrix[$symbol] = array_values(array_map(static fn(species $one): int => $one->atoms[$symbol] ?? 0, $species));
        }
        $matrix[''] = array_values(array_map(static fn(species $one): int => $one->charge, $species));
        return $matrix;
    }
}
