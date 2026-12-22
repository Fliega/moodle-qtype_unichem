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

namespace qtype_unichem\output;

use qtype_unichem\local\complex\geometry;
use qtype_unichem\local\complex\ligand;

/**
 * Template data of the picture of a complex.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class complex_picture {
    /**
     * Data for the template qtype_unichem/complex_picture.
     *
     * @param string $id Id of the element.
     * @param string $metal Symbol of the metal.
     * @param geometry[] $geometries Geometries that can be shown.
     * @param geometry|null $geometry Geometry to start with.
     * @param string[] $known Everything that can be at a position, see {@see ligand}.
     * @param string[] $tokens What is at each position, empty texts for free ones.
     * @param int[] $marks Indexes of positions to mark.
     * @return array
     */
    public static function export(
        string $id,
        string $metal,
        array $geometries,
        ?geometry $geometry,
        array $known,
        array $tokens,
        array $marks = []
    ): array {
        $data = [];
        foreach ($geometries as $one) {
            $data[$one->value] = [
                'sites' => $one->project(),
                'names' => array_map([geometry::class, 'get_site_label'], $one->get_site_names()),
            ];
        }
        return [
            'id' => $id,
            'label' => get_string('complexpicture', 'qtype_unichem'),
            'config' => json_encode([
                'metal' => $metal,
                'geometry' => $geometry?->value,
                'geometries' => (object)$data,
                'labels' => (object)array_combine($known, array_map([self::class, 'get_label'], $known)),
                'tokens' => $tokens, 'marks' => $marks,
            ], JSON_THROW_ON_ERROR),
        ];
    }

    /**
     * Data of a complex that does not change.
     *
     * @param string $metal Symbol of the metal.
     * @param string $geometry Geometry.
     * @param string[] $tokens What is at each position.
     * @param int[] $marks Indexes of positions to mark.
     * @param string $label Name for screen readers, empty for the usual one.
     * @return array
     */
    public static function export_complex(
        string $metal,
        string $geometry,
        array $tokens,
        array $marks = [],
        string $label = ''
    ): array {
        $shape = geometry::from($geometry);
        $known = array_filter(array_unique($tokens));
        $picture = self::export(\html_writer::random_id('uch-key'), $metal, [$shape], $shape, $known, $tokens, $marks);
        return ($label === '' ? [] : ['label' => $label]) + $picture;
    }

    /**
     * Text of a ligand in pictures and choices.
     *
     * @param string $token What is at a position.
     * @return string Not escaped.
     */
    public static function get_label(string $token): string {
        return formula::to_unicode(ligand::describe($token));
    }
}
