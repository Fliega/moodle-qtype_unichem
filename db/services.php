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
 * Web services of the chemistry question type.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'qtype_unichem_check_definition' => [
        'classname' => \qtype_unichem\external\check_definition::class,
        'description' => 'Finds the problems of a task before the question is saved.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'moodle/question:add',
    ],
    'qtype_unichem_read_spectrum' => [
        'classname' => \qtype_unichem\external\read_spectrum::class,
        'description' => 'Reads a spectrum from a JCAMP-DX file.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'moodle/question:add',
    ],
    'qtype_unichem_read_structure' => [
        'classname' => \qtype_unichem\external\read_structure::class,
        'description' => 'Draws the structure of SMILES or a MOL file.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'moodle/question:add',
    ],
    'qtype_unichem_read_template' => [
        'classname' => \qtype_unichem\external\read_template::class,
        'description' => 'Returns a ready-made question of the template library.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'moodle/question:add',
    ],
    'qtype_unichem_record_steps' => [
        'classname' => \qtype_unichem\external\record_steps::class,
        'description' => 'Stores the steps in which students work on their own answers.',
        'type' => 'write',
        'ajax' => true,
        'readonlysession' => true,
    ],
];
