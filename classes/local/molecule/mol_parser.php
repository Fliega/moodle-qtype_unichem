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
 * Reads MOL files of version V2000, and the first structure of an SD file.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class mol_parser {
    /** @var int Largest file in bytes. */
    public const MAX_SIZE = 200000;

    /** @var int[] Charges by their code in the atom lines. */
    private const CHARGES = [0 => 0, 1 => 3, 2 => 2, 3 => 1, 4 => 0, 5 => -1, 6 => -2, 7 => -3];

    /** @var array<int, int> Mass numbers to which the mass difference in the atom lines refers. */
    private const MASSES = [1 => 1, 5 => 11, 6 => 12, 7 => 14, 8 => 16, 9 => 19, 15 => 31, 16 => 32, 17 => 35, 35 => 80, 53 => 127];

    /** @var array[] Atoms with number, charge, isotope, unpaired and valence. */
    private array $atoms = [];

    /** @var array<int, float[]> Coordinates by atom. */
    private array $positions = [];

    /** @var array[] Bonds with from, to, order and stereo. */
    private array $bonds = [];

    /** @var bool Whether charges and radicals from the atom lines were dropped for those of the property lines. */
    private bool $replaced = false;

    /**
     * Read a MOL file.
     *
     * @param string $text Contents.
     * @param float[][]|null $positions Set to the coordinates x, y and z by atom of the file.
     * @return molecule
     * @throws molecule_exception If it cannot be read.
     */
    public static function parse(string $text, ?array &$positions = null): molecule {
        if (strlen($text) > self::MAX_SIZE) {
            throw new molecule_exception('toolong', self::MAX_SIZE);
        }
        $lines = preg_split('~\r\n|\r|\n~', $text);
        $counts = $lines[3] ?? '';
        if (str_contains($counts, 'V3000')) {
            throw new molecule_exception('version');
        }
        if (!preg_match('~^([ \d]{2}\d)([ \d]{2}\d)~', $counts, $match) || (int)$match[1] === 0) {
            throw new molecule_exception('mol', 4);
        }
        $parser = new self();
        $bondstart = 4 + (int)$match[1];
        $end = $bondstart + (int)$match[2];
        for ($line = 4; $line < $end; $line++) {
            $content = $lines[$line] ?? '';
            if (!($line < $bondstart ? $parser->read_atom($content) : $parser->read_bond($content))) {
                throw new molecule_exception('mol', $line + 1);
            }
        }
        for ($line = $end; $line < count($lines) && !str_starts_with($lines[$line], 'M  END'); $line++) {
            if (!$parser->read_property($lines[$line])) {
                throw new molecule_exception('mol', $line + 1);
            }
        }
        $positions = $parser->positions;
        return $parser->build();
    }

    /**
     * Read an atom line.
     *
     * @param string $line Line.
     * @return bool False if it is not valid.
     */
    private function read_atom(string $line): bool {
        $position = array_map('trim', str_split(str_pad(substr($line, 0, 30), 30), 10));
        if (count(array_filter($position, 'is_numeric')) !== 3) {
            return false;
        }
        $symbol = trim(substr($line, 31, 3));
        $heavy = ['D' => 2, 'T' => 3][$symbol] ?? 0;
        $number = $heavy ? 1 : element::get_number($symbol);
        $difference = (int)substr($line, 34, 2);
        if ($difference && !isset(self::MASSES[$number])) {
            return false;
        }
        $code = (int)substr($line, 36, 3);
        $this->atoms[] = [
            'number' => $number,
            'charge' => self::CHARGES[$code] ?? 0,
            'isotope' => $difference ? self::MASSES[$number] + $difference : $heavy,
            'unpaired' => $code === 4 ? 1 : 0,
            'valence' => (int)substr($line, 48, 3),
        ];
        $this->positions[] = array_map('floatval', $position);
        return isset(self::CHARGES[$code]);
    }

    /**
     * Read a bond line.
     *
     * @param string $line Line.
     * @return bool False if it is not valid.
     */
    private function read_bond(string $line): bool {
        [$from, $to, $order, $stereo] = array_map('intval', str_split(str_pad(substr($line, 0, 12), 12), 3));
        $this->bonds[] = ['from' => $from - 1, 'to' => $to - 1, 'order' => $order, 'stereo' => $stereo];
        return isset($this->atoms[$from - 1], $this->atoms[$to - 1]) && $order >= 1 && $order <= bond::AROMATIC;
    }

    /**
     * Read a property line. Lines with other properties are skipped.
     *
     * @param string $line Line.
     * @return bool False if it is not valid.
     */
    private function read_property(string $line): bool {
        if (!preg_match('~^M  (CHG|RAD|ISO)\s*\d+((?:\s+-?\d+\s+-?\d+)+)\s*$~', $line, $match)) {
            return !preg_match('~^M  (CHG|RAD|ISO)~', $line);
        }
        if ($match[1] !== 'ISO' && !$this->replaced) {
            $this->replaced = true;
            foreach (array_keys($this->atoms) as $index) {
                $this->atoms[$index]['charge'] = $this->atoms[$index]['unpaired'] = 0;
            }
        }
        foreach (array_chunk(preg_split('~\s+~', trim($match[2])), 2) as [$atom, $value]) {
            $index = (int)$atom - 1;
            if (!isset($this->atoms[$index])) {
                return false;
            }
            $value = (int)$value;
            match ($match[1]) {
                'CHG' => $this->atoms[$index]['charge'] = $value,
                'ISO' => $this->atoms[$index]['isotope'] = $value,
                // 2 is a radical, 1 and 3 are carbenes with two electrons.
                'RAD' => $this->atoms[$index]['unpaired'] = $value === 2 ? 1 : 2,
            };
        }
        return true;
    }

    /**
     * Make the molecule.
     *
     * @return molecule
     */
    private function build(): molecule {
        $aromatic = $sums = array_fill_keys(array_keys($this->atoms), 0);
        foreach ($this->bonds as $bond) {
            foreach ([$bond['from'], $bond['to']] as $index) {
                $aromatic[$index] |= (int)($bond['order'] === bond::AROMATIC);
                $sums[$index] += $bond['order'] === bond::AROMATIC ? 1.5 : $bond['order'];
            }
        }
        $builder = new molecule_builder();
        foreach ($this->atoms as $index => $atom) {
            // Valence 15 means no bonds at all.
            $valence = $atom['valence'] === 15 ? 0 : $atom['valence'];
            $hydrogens = $atom['valence'] ? max(0, $valence - (int)$sums[$index]) : null;
            $builder->add_atom(
                $atom['number'],
                $atom['charge'],
                $hydrogens,
                $atom['isotope'],
                (bool)$aromatic[$index],
                $atom['unpaired']
            );
        }
        $wedges = $open = [];
        foreach ($this->bonds as $bond) {
            $index = $builder->add_bond($bond['from'], $bond['to'], $bond['order']);
            if ($bond['order'] === 1 && in_array($bond['stereo'], [1, 6], true)) {
                $wedges[$index] = $bond['stereo'] === 1 ? 1 : -1;
            } else if ($bond['stereo'] === ($bond['order'] === 1 ? 4 : 3)) {
                $open[$index] = true;
            }
        }
        $unclear = (new stereo_reader($builder, $this->positions, $wedges, $open))->read();
        if ($unclear) {
            throw new molecule_exception('wedge', reset($unclear) + 1);
        }
        return $builder->build();
    }
}
