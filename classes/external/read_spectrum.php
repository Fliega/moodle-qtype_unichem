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
use qtype_unichem\local\spectrum\jcamp_parser;
use qtype_unichem\local\spectrum\spectrum_exception;

/**
 * Web service that reads a spectrum from a JCAMP-DX file, for authors of questions.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class read_spectrum extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'Context of the question'),
            'text' => new external_value(PARAM_RAW, 'Contents of a JCAMP-DX file'),
        ]);
    }

    /**
     * Read a spectrum.
     *
     * @param int $contextid Context of the question.
     * @param string $text Contents of a JCAMP-DX file.
     * @return array Spectrum as JSON and the reason why there is none, one of them empty.
     */
    public static function execute(int $contextid, string $text): array {
        ['contextid' => $contextid, 'text' => $text] = self::validate_parameters(
            self::execute_parameters(),
            ['contextid' => $contextid, 'text' => $text]
        );
        $context = \core\context::instance_by_id($contextid);
        self::validate_context($context);
        $capabilities = ['moodle/question:add', 'moodle/question:editall', 'moodle/question:editmine'];
        if (!has_any_capability($capabilities, $context)) {
            throw new \required_capability_exception($context, $capabilities[0], 'nopermissions', '');
        }
        try {
            $flags = JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION;
            return ['spectrum' => json_encode(jcamp_parser::parse($text), $flags), 'error' => ''];
        } catch (spectrum_exception $e) {
            return ['spectrum' => '', 'error' => $e->getMessage()];
        }
    }

    /**
     * Result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'spectrum' => new external_value(PARAM_RAW, 'Entry for the definition as JSON, empty if the file cannot be read'),
            'error' => new external_value(PARAM_TEXT, 'Reason why the file cannot be read, possibly empty'),
        ]);
    }
}
