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

/**
 * Shows questions in the Moodle App.
 *
 * The app has no modules of the site, so drawing areas and diagrams are replaced with a hint there. Everything that is typed or
 * chosen from a list works.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class mobile {
    /**
     * Template and script for questions.
     *
     * @param array $args Arguments of the app, not needed.
     * @return array
     */
    public static function get_question(array $args): array {
        $texts = [
            'drawing' => get_string('appdrawing', 'qtype_unichem'), 'picture' => get_string('apppicture', 'qtype_unichem'),
        ];
        $script = file_get_contents(__DIR__ . '/../../mobile/question.js');
        return [
            'templates' => [['id' => 'main', 'html' => file_get_contents(__DIR__ . '/../../mobile/question.html')]],
            'javascript' => 'const texts = ' . json_encode($texts, JSON_THROW_ON_ERROR | JSON_HEX_TAG) . ";\n" . $script,
        ];
    }
}
