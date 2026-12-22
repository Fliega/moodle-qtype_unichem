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
use qtype_unichem\local\author;
use qtype_unichem\local\variant\template;

/**
 * Web service that finds the problems of a task before the question is saved.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class check_definition extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'Context of the question'),
            'definition' => new external_value(PARAM_RAW, 'Task and key as JSON'),
            'procedural' => new external_value(PARAM_RAW, 'Rules for random variants as JSON, possibly empty'),
        ]);
    }

    /**
     * Check a task.
     *
     * @param int $contextid Context of the question.
     * @param string $definition Task and key as JSON.
     * @param string $procedural Rules for random variants as JSON, possibly empty.
     * @return array Problems.
     */
    public static function execute(int $contextid, string $definition, string $procedural): array {
        ['contextid' => $contextid, 'definition' => $definition, 'procedural' => $procedural] = self::validate_parameters(
            self::execute_parameters(),
            ['contextid' => $contextid, 'definition' => $definition, 'procedural' => $procedural]
        );
        $context = \core\context::instance_by_id($contextid);
        self::validate_context($context);
        author::require_access($context);
        return ['errors' => array_merge([], ...array_values(template::find_errors($definition, $procedural)))];
    }

    /**
     * Result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'errors' => new external_multiple_structure(new external_value(PARAM_RAW, 'Problem as plain text')),
        ]);
    }
}
