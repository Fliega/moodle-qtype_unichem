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
use core_external\external_single_structure;
use core_external\external_value;
use qtype_unichem\local\author;
use qtype_unichem\local\studio\library;

/**
 * Web service that returns a ready-made question of the template library.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class read_template extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'Context of the question'),
            'name' => new external_value(PARAM_ALPHANUMEXT, 'Name of the template'),
        ]);
    }

    /**
     * Read a template.
     *
     * @param int $contextid Context of the question.
     * @param string $name Name of the template.
     * @return array Definition and rules as JSON.
     */
    public static function execute(int $contextid, string $name): array {
        ['contextid' => $contextid, 'name' => $name] = self::validate_parameters(
            self::execute_parameters(),
            ['contextid' => $contextid, 'name' => $name]
        );
        $context = \core\context::instance_by_id($contextid);
        self::validate_context($context);
        author::require_access($context);
        if (!in_array($name, library::NAMES, true)) {
            throw new \invalid_parameter_exception('Unknown template');
        }
        $template = library::get($name);
        return ['definition' => $template->get_definition_json(), 'procedural' => $template->get_rules_json() ?? ''];
    }

    /**
     * Result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'definition' => new external_value(PARAM_RAW, 'Task and key as JSON'),
            'procedural' => new external_value(PARAM_RAW, 'Rules for random variants as JSON, possibly empty'),
        ]);
    }
}
