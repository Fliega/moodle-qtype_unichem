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

namespace qtype_unichem\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use qtype_unichem\local\recording\attempt_info;
use qtype_unichem\local\recording\recorder;

/**
 * Web service that stores the steps in which students work on their own answers.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class record_steps extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'steps' => new external_multiple_structure(new external_single_structure([
                'attemptid' => new external_value(PARAM_INT, 'Id of the question attempt'),
                'pageload' => new external_value(PARAM_ALPHANUM, 'Random name of the page view'),
                'seq' => new external_value(PARAM_INT, 'Number of the step in the page view, from 0'),
                'age' => new external_value(PARAM_INT, 'Milliseconds since the step'),
                'action' => new external_value(PARAM_ALPHA, 'What happened: open, change or leave'),
                'delta' => new external_value(PARAM_RAW, 'Change of the answer as JSON'),
            ])),
        ]);
    }

    /**
     * Store steps.
     *
     * @param array[] $steps Steps.
     * @return array Question attempts that take no more steps.
     */
    public static function execute(array $steps): array {
        global $USER;
        ['steps' => $steps] = self::validate_parameters(self::execute_parameters(), ['steps' => $steps]);
        if (count($steps) > recorder::MAX_BATCH) {
            throw new \invalid_parameter_exception('At most ' . recorder::MAX_BATCH . ' steps at a time');
        }
        $contexts = [];
        foreach (array_unique(array_column($steps, 'attemptid')) as $id) {
            $attempt = attempt_info::find($id);
            // The recorder refuses the attempts of others.
            if ($attempt?->userid === (int)$USER->id) {
                $contexts[$attempt->contextid] = true;
            }
        }
        foreach (array_keys($contexts) as $contextid) {
            self::validate_context(\core\context::instance_by_id($contextid));
        }
        return ['stopped' => recorder::save($steps, (int)$USER->id)];
    }

    /**
     * Result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'stopped' => new external_multiple_structure(
                new external_value(PARAM_INT, 'Id of a question attempt that takes no more steps')
            ),
        ]);
    }
}
