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

namespace qtype_unichem\local\studio;

use qtype_unichem\local\mode\definition;
use qtype_unichem\local\mode\kinetics_starter;
use qtype_unichem\local\variant\template;
use qtype_unichem\local\variant\variant_starter;

/**
 * Ready-made questions that authors can start from.
 *
 * The files in the folder "library" have a definition and possibly rules for random variants. In their texts, [[name]] stands for a
 * language string of the plugin.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class library {
    /** @var string[] Names of the entries, in the order in which they are listed. */
    public const NAMES = [
        'weak_acid', 'random_acid', 'limiting_reagent', 'dilution', 'buffer', 'equilibrium_constant', 'calorimetry', 'combustion',
        'redox_acidic', 'redox_basic', 'lewis_co2', 'lewis_cyanate', 'lewis_nitrate',
        'stereocentre', 'random_structure', 'alkene_geometry', 'amino_acid', 'aspirin', 'carboxylate', 'markovnikov',
        'substitution', 'random_synthesis', 'nitrile_synthesis', 'alkyne_synthesis',
        'proton_spectrum', 'infrared', 'mass', 'elucidation', 'titration', 'random_titration', 'polyprotic', 'redox_titration',
        'octahedral_complex', 'cisplatin', 'chelate', 'tetrahedral_field', 'random_field',
        'energy_profile', 'rate_law', 'random_rate', 'initial_rates', 'arrhenius', 'gas_cycle', 'phase_diagram', 'water_diagram',
    ];

    /** @var string Start of the names of entries that are examples of random variants. */
    private const RANDOM = 'random_';

    /**
     * An entry.
     *
     * @param string $name One of the names.
     * @return template Definition with its rules, if it has any.
     */
    public static function get(string $name): template {
        if (!in_array($name, self::NAMES, true)) {
            throw new \coding_exception('Unknown template: ' . $name);
        }
        if (str_starts_with($name, self::RANDOM)) {
            return variant_starter::get(substr($name, strlen(self::RANDOM)));
        }
        $starter = match ($name) {
            'weak_acid' => definition::starter(),
            'stereocentre' => definition::structure_starter(),
            'substitution' => definition::mechanism_starter(),
            'proton_spectrum' => definition::spectroscopy_starter(),
            'titration' => definition::titration_starter(),
            'octahedral_complex' => definition::inorganic_starter(),
            'energy_profile' => kinetics_starter::profile(),
            'rate_law' => kinetics_starter::rate_law(),
            'gas_cycle' => kinetics_starter::gas_path(),
            'phase_diagram' => kinetics_starter::phase_diagram(),
            default => null,
        };
        return $starter === null ? self::read_file($name) : template::read($starter->to_json(), null);
    }

    /**
     * Read an entry from its file.
     *
     * @param string $name Name of the entry.
     * @return template
     */
    private static function read_file(string $name): template {
        $json = file_get_contents(__DIR__ . "/../../../library/$name.json");
        $data = self::translate(json_decode($json, true, 32, JSON_THROW_ON_ERROR));
        $rules = isset($data['rules']) ? json_encode($data['rules'], JSON_THROW_ON_ERROR) : null;
        return template::read(definition::encode($data['definition']), $rules);
    }

    /**
     * Put language strings into the texts of an entry.
     *
     * @param mixed $value Value.
     * @return mixed
     */
    private static function translate(mixed $value): mixed {
        if (is_array($value)) {
            return array_map(self::translate(...), $value);
        }
        return is_string($value) ? preg_replace_callback(
            '~\[\[(\w+)\]\]~',
            static fn(array $match): string => get_string($match[1], 'qtype_unichem'),
            $value
        ) : $value;
    }

    /**
     * What authors see of all entries.
     *
     * @return array[] Each with name, title, mode, contents, the names of its parts, and israndom.
     */
    public static function export(): array {
        $entries = [];
        foreach (self::NAMES as $name) {
            $template = self::get($name);
            $data = json_decode($template->get_definition_json(), true);
            $parts = array_values(array_intersect(definition::get_modes()[$data['mode']], array_keys($data)));
            $entries[] = [
                'name' => $name,
                'title' => get_string('library_' . $name, 'qtype_unichem'),
                'mode' => $data['mode'],
                'modename' => get_string('mode_' . $data['mode'], 'qtype_unichem'),
                'contents' => implode(', ', array_map(schema::get_part_label(...), $parts)),
                'israndom' => $template->has_rules(),
            ];
        }
        return $entries;
    }
}
