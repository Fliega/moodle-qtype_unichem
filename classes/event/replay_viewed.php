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

namespace qtype_unichem\event;

/**
 * Somebody looked at the recorded steps of an attempt at a question.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class replay_viewed extends \core\event\base {
    #[\Override]
    protected function init() {
        $this->data['objecttable'] = 'question_attempts';
        $this->data['crud'] = 'r';
        $this->data['edulevel'] = self::LEVEL_TEACHING;
    }

    #[\Override]
    public static function get_name() {
        return get_string('eventreplayviewed', 'qtype_unichem');
    }

    #[\Override]
    public function get_description() {
        return "The user with id '$this->userid' viewed the recorded steps of the user with id '$this->relateduserid' "
            . "in the question attempt with id '$this->objectid'.";
    }

    #[\Override]
    public function get_url() {
        return new \core\url('/question/type/unichem/replay.php', ['id' => $this->objectid]);
    }

    #[\Override]
    protected function validate_data() {
        parent::validate_data();
        if (!isset($this->relateduserid)) {
            throw new \coding_exception('The \'relateduserid\' must be set.');
        }
    }

    #[\Override]
    public static function get_objectid_mapping() {
        return ['db' => 'question_attempts', 'restore' => \core\event\base::NOT_MAPPED];
    }
}
