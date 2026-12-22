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
 * A complex: what sits at each position of a geometry. Ligands count as points, and it does not matter how the complex is turned.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class arrangement {
    /**
     * Constructor.
     *
     * @param geometry $geometry Geometry.
     * @param string[] $tokens What sits at each position, see {@see ligand}.
     */
    public function __construct(
        /** @var geometry Geometry. */
        public readonly geometry $geometry,
        /** @var string[] What sits at each position. */
        public readonly array $tokens,
    ) {
    }

    /**
     * What sits at the positions after an operation.
     *
     * @param operation $operation Operation.
     * @return string[]
     */
    private function move(operation $operation): array {
        $moved = array_combine($operation->permute($this->geometry->get_sites()), $this->tokens);
        ksort($moved);
        return $moved;
    }

    /**
     * Text that does not depend on the letters given to chelates.
     *
     * @param string[] $tokens What sits at each position.
     * @return string
     */
    private static function write(array $tokens): string {
        $letters = $counts = [];
        foreach ($tokens as $index => $token) {
            $parts = explode(' ', $token);
            if (isset($parts[1])) {
                [$name, $letter] = $parts;
                $letters[$name][$letter] ??= $counts[$name] = ($counts[$name] ?? 0) + 1;
                $parts[1] = $letters[$name][$letter];
            }
            $tokens[$index] = implode(' ', $parts);
        }
        return implode('|', $tokens);
    }

    /**
     * All ways to write the complex.
     *
     * @param bool $isproper Whether to turn it, and not to mirror it.
     * @return string[]
     */
    private function get_images(bool $isproper): array {
        $images = [];
        foreach (symmetry::get_operations($this->geometry) as $operation) {
            if ($operation->is_proper() === $isproper) {
                $images[self::write($this->move($operation))] = true;
            }
        }
        return array_map('strval', array_keys($images));
    }

    /**
     * Whether another complex of the same geometry is the same.
     *
     * @param self $other Other complex.
     * @return bool
     */
    public function equals(self $other): bool {
        return in_array(self::write($other->tokens), $this->get_images(true), true);
    }

    /**
     * Whether another complex of the same geometry is the mirror image.
     *
     * @param self $other Other complex.
     * @return bool
     */
    public function mirrors(self $other): bool {
        return in_array(self::write($other->tokens), $this->get_images(false), true);
    }

    /**
     * Positions where another complex of the same geometry has something else. Letters of chelates do not matter.
     *
     * @param string[] $tokens What sits at each position of the other complex.
     * @return int[] Indexes of the positions.
     */
    public function find_differences(array $tokens): array {
        $plain = static fn(string $token): string => preg_replace('~ [a-z]\b~', '', $token);
        return array_keys(array_diff_assoc(array_map($plain, $tokens), array_map($plain, $this->tokens)));
    }

    /**
     * The same complex, turned so that it looks as much as possible like another one.
     *
     * @param self $other Complex of the same geometry.
     * @return self
     */
    public function turn_towards(self $other): self {
        $best = $this;
        $fewest = count($this->find_differences($other->tokens));
        foreach (symmetry::get_operations($this->geometry) as $operation) {
            $turned = $operation->is_proper() ? new self($this->geometry, $this->move($operation)) : $this;
            $count = count($turned->find_differences($other->tokens));
            if ($count < $fewest) {
                [$best, $fewest] = [$turned, $count];
            }
        }
        return $best;
    }

    /**
     * Whether the complex differs from its mirror image.
     *
     * @return bool
     */
    public function is_chiral(): bool {
        return !$this->mirrors($this);
    }

    /**
     * What is bound to the metal, whatever the position.
     *
     * @return array<string, int[]> Indexes of the positions by ligand and donor atom.
     */
    public function get_donors(): array {
        $donors = [];
        foreach ($this->tokens as $index => $token) {
            $parts = explode(' ', $token);
            unset($parts[1]);
            $donors[implode(' ', $parts)][] = $index;
        }
        ksort($donors);
        return $donors;
    }

    /**
     * Whether all chelates can reach their positions.
     *
     * @param ligand[] $ligands Ligands of the task.
     * @return bool
     */
    public function has_possible_chelates(array $ligands): bool {
        $chelates = [];
        foreach ($this->tokens as $index => $token) {
            [$name, $letter] = explode(' ', $token) + [1 => ''];
            $chelates[$name][$letter][$index] = $token;
        }
        foreach (array_filter($ligands, static fn(ligand $ligand): bool => (bool)$ligand->donors) as $ligand) {
            foreach ($chelates[$ligand->name] ?? [] as $tokens) {
                if (!$ligand->fits($tokens, $this->geometry)) {
                    return false;
                }
            }
        }
        return true;
    }

    /**
     * Name of the point group.
     *
     * @return string One of {@see symmetry::GROUPS}.
     */
    public function get_point_group(): string {
        if ($this->geometry === geometry::LINEAR) {
            return count($this->get_donors()) === 1 ? 'Dinfh' : 'Cinfv';
        }
        $own = self::write($this->tokens);
        return symmetry::get_group(array_filter(
            symmetry::get_operations($this->geometry),
            fn(operation $operation): bool => self::write($this->move($operation)) === $own
        ));
    }

    /**
     * Which of two isomers this is, for complexes with two kinds of donors where these names are clear.
     *
     * @return string|null cis, trans, fac or mer, or null if the names do not fit.
     */
    public function get_isomer(): ?string {
        $donors = array_values($this->get_donors());
        usort($donors, static fn(array $one, array $other): int => count($one) <=> count($other));
        $counts = $this->geometry->value . ' ' . implode(' ', array_map('count', $donors));
        $names = [
            'octahedral 2 4' => ['cis', 'trans'], 'octahedral 3 3' => ['fac', 'mer'], 'square_planar 2 2' => ['cis', 'trans'],
        ];
        // Complexes with chelates of three donor atoms have names of their own.
        $letters = array_filter(array_map(
            static fn(string $token): string => implode(' ', array_slice(explode(' ', $token . ' '), 0, 2)),
            $this->tokens
        ), static fn(string $chelate): bool => !str_ends_with($chelate, ' '));
        if (!isset($names[$counts]) || ($letters && max(array_count_values($letters)) > 2)) {
            return null;
        }
        foreach ($donors[0] as $first) {
            foreach ($donors[0] as $second) {
                if ($this->geometry->are_opposite($first, $second)) {
                    return $names[$counts][1];
                }
            }
        }
        return $names[$counts][0];
    }

    /**
     * Number of stereoisomers with this geometry and these ligands. Mirror images count as two.
     *
     * @param ligand[] $ligands Ligands of the task.
     * @return int
     */
    public function count_isomers(array $ligands): int {
        $count = 0;
        $seen = [];
        foreach (self::get_orders($this->tokens) as $tokens) {
            if (isset($seen[self::write($tokens)])) {
                continue;
            }
            $isomer = new self($this->geometry, $tokens);
            $seen += array_fill_keys($isomer->get_images(true), true);
            $count += $isomer->has_possible_chelates($ligands) ? 1 : 0;
        }
        return $count;
    }

    /**
     * All different orders of a list.
     *
     * @param string[] $tokens List.
     * @return \Generator<int, string[]>
     */
    private static function get_orders(array $tokens): \Generator {
        if (!$tokens) {
            yield [];
        }
        foreach (array_unique($tokens) as $index => $first) {
            foreach (self::get_orders(array_values(array_diff_key($tokens, [$index => 0]))) as $rest) {
                yield [$first, ...$rest];
            }
        }
    }
}
