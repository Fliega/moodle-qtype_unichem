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

namespace qtype_unichem\local\recording;

use qtype_unichem\local\molecule\drawing;
use qtype_unichem\local\molecule\molecule_exception;

/**
 * Describes in words how a drawing changed.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class drawing_change {
    /** @var int Largest number of atoms, bonds or arrows that are named. */
    private const MAX_NAMES = 8;

    /** @var array<int, string> Signs of bonds by their order. */
    private const BONDS = [1 => "\u{2013}", 2 => '=', 3 => "\u{2261}"];

    /**
     * Describe a change.
     *
     * @param string $before Drawing as JSON, possibly empty.
     * @param string $after Drawing as JSON, possibly empty.
     * @return string|null Null if one of them is not a drawing.
     */
    public static function describe(string $before, string $after): ?string {
        try {
            $empty = new drawing([], []);
            $old = self::list_parts($before === '' ? $empty : drawing::from_json($before));
            $new = self::list_parts($after === '' ? $empty : drawing::from_json($after));
        } catch (molecule_exception $e) {
            return null;
        }
        $changed = $moved = [];
        foreach (array_intersect_key($new, $old) as $key => $part) {
            if ($part['look'] !== $old[$key]['look']) {
                $changed[] = $old[$key]['name'] . " \u{2192} " . $part['name'];
            } else if ($part['place'] !== $old[$key]['place']) {
                $moved[] = $part['name'];
            }
        }
        $texts = array_filter([
            self::write('stepadded', array_column(array_diff_key($new, $old), 'name')),
            self::write('stepremoved', array_column(array_diff_key($old, $new), 'name')),
            self::write('stepchanged', $changed),
            self::write('stepmoved', $moved),
        ]);
        return $texts ? implode(' ', $texts) : get_string('stepsame', 'qtype_unichem');
    }

    /**
     * Write a list of names.
     *
     * @param string $string Language string.
     * @param string[] $names Names.
     * @return string Empty if there are no names.
     */
    private static function write(string $string, array $names): string {
        if (!$names) {
            return '';
        }
        $shown = array_slice($names, 0, self::MAX_NAMES);
        $more = count($names) > count($shown) ? ", \u{2026}" : '';
        return get_string($string, 'qtype_unichem', implode(', ', $shown) . $more);
    }

    /**
     * Atoms, bonds and arrows of a drawing.
     *
     * @param drawing $drawing Drawing.
     * @return array<string, array> Name, look and place by a key that stays the same when the part changes.
     */
    private static function list_parts(drawing $drawing): array {
        $parts = $names = [];
        foreach ($drawing->atoms as $index => $atom) {
            $names[] = $atom['element'] . ($index + 1);
            $name = $names[$index] . ($atom['charge'] ? sprintf(' (%+d)', $atom['charge']) : '');
            $look = [$atom['element'], $atom['charge'], $atom['isotope'], $atom['radical']];
            $parts['atom ' . $atom['id']] = ['name' => $name, 'look' => $look, 'place' => [$atom['x'], $atom['y']]];
        }
        foreach ($drawing->bonds as $bond) {
            $ends = [$bond['from'], $bond['to']];
            sort($ends);
            $name = $names[$ends[0]] . self::BONDS[$bond['order']] . $names[$ends[1]]
                . ($bond['stereo'] === '' ? '' : ' (' . get_string('bond' . $bond['stereo'], 'qtype_unichem') . ')');
            // The narrow end of a wedge matters.
            $look = [$bond['order'], $bond['stereo'], $bond['stereo'] === '' ? null : $bond['from']];
            $parts['bond ' . self::write_ids($drawing, $ends)] = ['name' => $name, 'look' => $look, 'place' => null];
        }
        foreach ($drawing->arrows as $arrow) {
            $key = 'arrow ' . self::write_ids($drawing, $arrow->source) . ' ' . self::write_ids($drawing, $arrow->sink);
            $name = $drawing->with_arrows([$arrow])->describe_arrows();
            $parts[$key] = ['name' => $name, 'look' => $arrow->half, 'place' => null];
        }
        return $parts;
    }

    /**
     * Ids of atoms as a part of a key.
     *
     * @param drawing $drawing Drawing.
     * @param int[] $atoms Indexes of the atoms.
     * @return string
     */
    private static function write_ids(drawing $drawing, array $atoms): string {
        $ids = array_map(static fn(int $atom): string => $drawing->atoms[$atom]['id'], $atoms);
        sort($ids);
        return implode('-', $ids);
    }
}
