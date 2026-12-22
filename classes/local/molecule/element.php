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
 * Symbols and atomic numbers of the elements.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class element {
    /** @var string Symbols in the order of the atomic numbers. */
    private const SYMBOLS = 'H He Li Be B C N O F Ne Na Mg Al Si P S Cl Ar K Ca Sc Ti V Cr Mn Fe Co Ni Cu Zn Ga Ge As Se Br Kr '
        . 'Rb Sr Y Zr Nb Mo Tc Ru Rh Pd Ag Cd In Sn Sb Te I Xe Cs Ba La Ce Pr Nd Pm Sm Eu Gd Tb Dy Ho Er Tm Yb Lu '
        . 'Hf Ta W Re Os Ir Pt Au Hg Tl Pb Bi Po At Rn Fr Ra Ac Th Pa U Np Pu Am Cm Bk Cf Es Fm Md No Lr '
        . 'Rf Db Sg Bh Hs Mt Ds Rg Cn Nh Fl Mc Lv Ts Og';

    /** @var string[]|null Symbols by atomic number. */
    private static ?array $symbols = null;

    /**
     * Symbols by atomic number.
     *
     * @return string[]
     */
    private static function get_symbols(): array {
        if (self::$symbols === null) {
            $symbols = explode(' ', self::SYMBOLS);
            self::$symbols = array_combine(range(1, count($symbols)), $symbols);
        }
        return self::$symbols;
    }

    /**
     * All symbols in the order of the atomic numbers.
     *
     * @return string Symbols with spaces between them.
     */
    public static function get_all_symbols(): string {
        return self::SYMBOLS;
    }

    /**
     * Atomic number of a symbol.
     *
     * @param string $symbol Symbol with the right upper and lower case.
     * @return int
     * @throws molecule_exception If there is no such element.
     */
    public static function get_number(string $symbol): int {
        $number = array_search($symbol, self::get_symbols(), true);
        if ($number === false) {
            throw new molecule_exception('element', $symbol);
        }
        return $number;
    }

    /**
     * Symbol of an atomic number.
     *
     * @param int $number Atomic number.
     * @return string
     */
    public static function get_symbol(int $number): string {
        return self::get_symbols()[$number];
    }

    /**
     * Valence electrons of a main group element.
     *
     * @param int $number Atomic number.
     * @return int|null Null for transition metals, lanthanides and actinides.
     */
    public static function get_valence_electrons(int $number): ?int {
        $previous = 0;
        foreach ([2, 10, 18, 36, 54, 86] as $noble) {
            if ($number <= $noble) {
                $group = $number - $previous;
                $fromend = $noble - $number;
                return match (true) {
                    $group <= 2 => $group,
                    $fromend <= 5 => 8 - $fromend,
                    default => null,
                };
            }
            $previous = $noble;
        }
        return null;
    }
}
