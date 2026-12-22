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
 * Reads SMILES.
 *
 * Tetrahedral centres and double bond geometry are read. Other stereochemistry, wildcards, quadruple bonds and reactions
 * are refused; atom map numbers are skipped.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class smiles_parser {
    /** @var int Longest text that is read. */
    public const MAX_LENGTH = 2000;

    /** @var array<int, int[]> Valences of atoms without brackets where SMILES differs from {@see valence}. */
    private const VALENCES = [7 => [3, 5], 17 => [1], 35 => [1], 53 => [1]];

    /** @var array<string, int> Bond orders. */
    private const ORDERS = ['' => 1, '-' => 1, '/' => 1, '\\' => 1, '=' => 2, '#' => 3, ':' => bond::AROMATIC];

    /** @var string Tokens: atom in brackets, atom, bond, ring number, other. */
    private const TOKENS = '~\G(?:\[(?<bracket>[^\[\]]*)\]|(?<atom>Cl|Br|[BCNOPSFIbcnops])|(?<bond>[-=#:/\\\\])'
        . '|(?<ring>\d|%\d\d)|(?<other>[().]))~';

    /** @var string Contents of brackets. */
    private const BRACKET = '~^(?<isotope>\d{1,3})?(?<symbol>[A-Z][a-z]?|as|se|[bcnops])(?<centre>@@|@|@TH1|@TH2)?'
        . '(?:H(?<hydrogens>\d?))?(?<charge>\+\d{1,2}|-\d{1,2}|\++|-+)?(?::\d+)?$~';

    /** @var molecule_builder Molecule. */
    private readonly molecule_builder $builder;

    /** @var int|null Atom that gets the next bond. */
    private ?int $last = null;

    /** @var int[] Atoms at which open branches start. */
    private array $branches = [];

    /** @var string Bond symbol waiting for its second atom. */
    private string $bond = '';

    /** @var array<int, array> Open rings: atom, bond symbol and place among the neighbours of the atom. */
    private array $rings = [];

    /** @var bool[] Whether an atom is aromatic. */
    private array $aromatic = [];

    /** @var array<int, int[]> Neighbours by atom as they are written. */
    private array $order = [];

    /** @var array<int, bool> Atoms that were bound to the atom before as keys. */
    private array $chained = [];

    /** @var array<int, bool> Stereocentres; true if the neighbours run clockwise. */
    private array $centres = [];

    /** @var array<int, array<int, int>> 1 if the second atom is above the first, -1 if below. */
    private array $sides = [];

    /**
     * Constructor.
     */
    private function __construct() {
        $this->builder = new molecule_builder(self::VALENCES);
    }

    /**
     * Read SMILES.
     *
     * @param string $smiles SMILES.
     * @return molecule
     * @throws molecule_exception If it cannot be read.
     */
    public static function parse(string $smiles): molecule {
        $smiles = trim($smiles);
        if ($smiles === '' || strlen($smiles) > self::MAX_LENGTH) {
            throw new molecule_exception($smiles === '' ? 'empty' : 'toolong', self::MAX_LENGTH);
        }
        $parser = new self();
        for ($place = 0; $place < strlen($smiles); $place += strlen($match[0])) {
            if (!preg_match(self::TOKENS, $smiles, $match, PREG_UNMATCHED_AS_NULL, $place) || !$parser->read($match)) {
                throw new molecule_exception('syntax', $place + 1);
            }
        }
        if ($parser->rings || $parser->branches || $parser->bond !== '' || $parser->last === null) {
            throw new molecule_exception($parser->rings ? 'ring' : 'syntax', $parser->rings ? null : strlen($smiles));
        }
        $parser->set_centres();
        $parser->set_geometries();
        return $parser->builder->build();
    }

    /**
     * Read one token.
     *
     * @param array $match Match of {@see smiles_parser::TOKENS}.
     * @return bool False if it cannot stand here.
     */
    private function read(array $match): bool {
        if (isset($match['bond'])) {
            $fits = $this->last !== null && $this->bond === '';
            $this->bond = $match['bond'];
            return $fits;
        }
        if (isset($match['ring'])) {
            return $this->last !== null && $this->read_ring((int)ltrim($match['ring'], '%'));
        }
        if (isset($match['other'])) {
            return $this->bond === '' && $this->last !== null && $this->read_structure($match['other']);
        }
        return isset($match['atom']) ? $this->read_atom($match['atom']) : $this->read_bracket($match['bracket']);
    }

    /**
     * Read a branch or the end of a part.
     *
     * @param string $token Bracket or dot.
     * @return bool
     */
    private function read_structure(string $token): bool {
        if ($token === '(') {
            $this->branches[] = $this->last;
            return true;
        }
        if ($token === '.') {
            $this->last = null;
            return true;
        }
        $this->last = array_pop($this->branches);
        return $this->last !== null;
    }

    /**
     * Read an atom without brackets.
     *
     * @param string $symbol Symbol, in lower case if aromatic.
     * @return bool
     */
    private function read_atom(string $symbol): bool {
        $aromatic = ctype_lower($symbol);
        $this->append($this->builder->add_atom(element::get_number(ucfirst($symbol)), aromatic: $aromatic), $aromatic);
        return true;
    }

    /**
     * Read an atom in brackets.
     *
     * @param string $text Text between the brackets.
     * @return bool
     */
    private function read_bracket(string $text): bool {
        if (!preg_match(self::BRACKET, $text, $match, PREG_UNMATCHED_AS_NULL)) {
            return false;
        }
        $symbol = $match['symbol'];
        $aromatic = ctype_lower($symbol);
        $hydrogens = $match['hydrogens'] === '' ? 1 : (int)$match['hydrogens'];
        $charge = $match['charge'] ?? '0';
        if (!ctype_digit(substr($charge, -1))) {
            $charge = $charge[0] . strlen($charge);
        }
        $index = $this->builder->add_atom(
            element::get_number(ucfirst($symbol)),
            (int)$charge,
            $hydrogens,
            (int)$match['isotope'],
            $aromatic
        );
        $this->append($index, $aromatic);
        // A lone pair counts like the hydrogen atom: both come right after the atom before.
        $this->order[$index] = [...$this->order[$index], ...array_fill(0, $hydrogens, molecule::IMPLICIT)];
        if (isset($match['centre'])) {
            $this->centres[$index] = in_array($match['centre'], ['@@', '@TH2'], true);
        }
        return true;
    }

    /**
     * Bind a new atom to the last one.
     *
     * @param int $index New atom.
     * @param bool $aromatic Whether it is aromatic.
     */
    private function append(int $index, bool $aromatic): void {
        $this->aromatic[$index] = $aromatic;
        $this->order[$index] = [];
        if ($this->last !== null) {
            $this->add_bond($this->last, $index, $this->bond);
            $this->order[$this->last][] = $index;
            $this->order[$index][] = $this->last;
            $this->chained[$index] = true;
        }
        $this->bond = '';
        $this->last = $index;
    }

    /**
     * Open or close a ring.
     *
     * @param int $number Ring number.
     * @return bool
     */
    private function read_ring(int $number): bool {
        $symbol = $this->bond;
        $this->bond = '';
        if (!isset($this->rings[$number])) {
            $this->rings[$number] = [$this->last, $symbol, count($this->order[$this->last])];
            $this->order[$this->last][] = molecule::IMPLICIT;
            return true;
        }
        [$start, $first, $place] = $this->rings[$number];
        unset($this->rings[$number]);
        // Seen from the other end, a slash leans the other way.
        $turned = strtr($symbol, '/\\', '\\/');
        if ($first !== '' && $symbol !== '' && $first !== $turned) {
            return false;
        }
        $this->add_bond($start, $this->last, $first === '' ? $turned : $first);
        $this->order[$start][$place] = $this->last;
        $this->order[$this->last][] = $start;
        return true;
    }

    /**
     * Add a bond.
     *
     * @param int $from First atom.
     * @param int $to Second atom.
     * @param string $symbol Bond symbol, possibly empty.
     */
    private function add_bond(int $from, int $to, string $symbol): void {
        $both = $this->aromatic[$from] && $this->aromatic[$to];
        if ($symbol === ':' && !$both) {
            throw new molecule_exception('aromatic');
        }
        $this->builder->add_bond($from, $to, $symbol === '' && $both ? bond::AROMATIC : self::ORDERS[$symbol]);
        if ($symbol === '/' || $symbol === '\\') {
            $this->sides[$from][$to] = $symbol === '/' ? 1 : -1;
            $this->sides[$to][$from] = -$this->sides[$from][$to];
        }
    }

    /**
     * Pass on the stereocentres.
     */
    private function set_centres(): void {
        foreach ($this->centres as $index => $clockwise) {
            $neighbours = $this->order[$index];
            if (count($neighbours) === 3) {
                array_splice($neighbours, isset($this->chained[$index]) ? 1 : 0, 0, [molecule::IMPLICIT]);
            }
            if (count($neighbours) !== 4) {
                throw new molecule_exception('stereo');
            }
            $this->builder->set_centre($index, $clockwise ? molecule::invert($neighbours) : $neighbours);
        }
    }

    /**
     * Pass on the geometry of double bonds.
     */
    private function set_geometries(): void {
        foreach ($this->builder->get_bonds() as $index => $bond) {
            if ($bond['order'] !== 2) {
                continue;
            }
            $first = $this->get_side($bond['from'], $bond['to']);
            $second = $this->get_side($bond['to'], $bond['from']);
            if ($first && $second) {
                if (!$first[2] || !$second[2]) {
                    throw new molecule_exception('stereo');
                }
                $this->builder->set_geometry($index, $first[0], $second[0], $first[1] === $second[1]);
            }
        }
    }

    /**
     * A neighbour with a slash at one end of a double bond.
     *
     * @param int $atom Atom of the double bond.
     * @param int $partner Other atom of the double bond.
     * @return array|null The neighbour, its side and whether another one is on the other side; null if there is none.
     */
    private function get_side(int $atom, int $partner): ?array {
        $sides = $this->sides[$atom] ?? [];
        unset($sides[$partner]);
        if (!$sides) {
            return null;
        }
        $neighbour = array_key_first($sides);
        return [$neighbour, $sides[$neighbour], count(array_unique($sides)) === count($sides)];
    }
}
