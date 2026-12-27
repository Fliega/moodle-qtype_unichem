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

/**
 * Questions and answers for the trial with realistic data.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_unichem\local\studio\library;

/**
 * Questions and answers for the trial with realistic data.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_unichem_sample_data {
    /** @var array[] Settings that differ from the usual ones, by the name of the template. */
    private const SETTINGS = [
        'weak_acid' => ['enforcesigfigs' => 1],
        'buffer' => ['enforcesigfigs' => 1, 'sigfigtolerance' => 1],
        'dilution' => ['negativepenalty' => 0.25],
        'stereocentre' => ['valencelinter' => 'warn'],
        'amino_acid' => ['enforcestereo' => 0],
        'carboxylate' => ['valencelinter' => 'ignore'],
        'nitrile_synthesis' => ['cascadegrading' => 0],
        'chelate' => ['enforcestereo' => 0],
        'rate_law' => ['numerictolerance' => 10],
    ];

    /**
     * Form data of the questions: one for every template of the library.
     *
     * @return stdClass[]
     */
    public function forms(): array {
        $forms = [];
        foreach (library::NAMES as $name) {
            $template = library::get($name);
            $text = '<p>Task for A &amp; B, p&lt;0.05: ' . str_replace('_', ' ', $name) . '. Größe, 細胞, 🧪</p>';
            if ($name === 'random_acid') {
                $text .= '<p>Ka of {{acid.formula:formula}} is {{acid.ka:2}}.</p>';
            }
            $forms[] = (object)((self::SETTINGS[$name] ?? []) + [
                'name' => ucfirst(str_replace('_', ' ', $name)) . ' "A & B" p < 0.05',
                'questiontext' => ['text' => $text, 'format' => FORMAT_HTML],
                'generalfeedback' => ['text' => '<p>See chapter 3 &amp; 4.</p>', 'format' => FORMAT_HTML],
                'defaultmark' => 1,
                'penalty' => 0.3333333,
                'definition' => $template->get_definition_json(),
                'procedural' => $template->get_rules_json(),
                'canvaswidth' => 850,
                'canvasheight' => 550,
                'enforcestereo' => 1,
                'enforcesigfigs' => 0,
                'sigfigtolerance' => 0,
                'numerictolerance' => 2,
                'cascadegrading' => 1,
                'valencelinter' => 'penalize',
                'negativepenalty' => 0,
                'hint' => [
                    ['text' => 'Look at the units &amp; signs.', 'format' => FORMAT_HTML],
                    ['text' => 'Start again with the first line.', 'format' => FORMAT_HTML],
                ],
            ]);
        }
        return $forms;
    }

    /**
     * Answer of one kind to a question.
     *
     * @param qtype_unichem_question $question Question of an attempt.
     * @param string $kind One of right, partly, wrong and empty.
     * @return string[]
     */
    public function answer(qtype_unichem_question $question, string $kind): array {
        if ($kind === 'empty') {
            return [];
        }
        $response = $question->get_correct_response();
        if ($kind === 'right') {
            return $response;
        }
        $index = 0;
        foreach ($response as $field => $value) {
            // Every second field stays right in answers that are partly right.
            if ($kind === 'wrong' || $index % 2 || count($response) === 1) {
                $response[$field] = $this->spoil($value);
            }
            $index++;
        }
        return $response;
    }

    /**
     * Change the right value of a field into a wrong one that can be entered.
     *
     * @param string $value Right value.
     * @return string
     */
    private function spoil(string $value): string {
        $drawing = json_decode($value, true);
        if (is_array($drawing)) {
            if (!empty($drawing['arrows'])) {
                array_pop($drawing['arrows']);
            } else {
                // Another element in the first atom.
                $drawing['atoms'][0]['element'] = 'S';
            }
            return json_encode($drawing);
        }
        $others = ['cis' => 'trans', 'trans' => 'cis', 'chiral' => 'achiral', 'achiral' => 'chiral', 'high' => 'low',
            'low' => 'high', 'u' => 'ud', 'ud' => 'u', 'solid' => 'gas', 'gas' => 'liquid', 'liquid' => 'solid'];
        if (preg_match('~^[+-]?[\d.]+(?:e-?\d+)?~', $value, $match)) {
            return (((float)$match[0]) * 3 + 1) . substr($value, strlen($match[0]));
        }
        return $others[$value] ?? '';
    }
}
