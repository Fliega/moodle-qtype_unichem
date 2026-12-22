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

namespace qtype_unichem\local;

/**
 * Access of authors to the tools of the editing form.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class author {
    /** @var string[] Capabilities of which one is enough. */
    private const CAPABILITIES = ['moodle/question:add', 'moodle/question:editall', 'moodle/question:editmine'];

    /**
     * Check that the user can write questions.
     *
     * @param \core\context $context Context of the question.
     * @throws \required_capability_exception If not.
     */
    public static function require_access(\core\context $context): void {
        if (!has_any_capability(self::CAPABILITIES, $context)) {
            throw new \required_capability_exception($context, self::CAPABILITIES[0], 'nopermissions', '');
        }
    }
}
