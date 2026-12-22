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

namespace qtype_unichem\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\transform;
use core_privacy\local\request\writer;

/**
 * Privacy provider. The plugin remembers the settings of the last new question as user preferences.
 *
 * Answers belong to the question engine, which exports and deletes them.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\user_preference_provider {
    /** @var string[] Remembered settings. */
    private const PREFERENCES = [
        'defaultmark', 'penalty', 'numerictolerance', 'enforcesigfigs', 'sigfigtolerance', 'negativepenalty',
    ];

    #[\Override]
    public static function get_metadata(collection $collection): collection {
        foreach (self::PREFERENCES as $name) {
            $collection->add_user_preference('qtype_unichem_' . $name, 'privacy:preference:' . $name);
        }
        return $collection;
    }

    #[\Override]
    public static function export_user_preferences(int $userid) {
        foreach (self::PREFERENCES as $name) {
            $value = get_user_preferences('qtype_unichem_' . $name, null, $userid);
            if ($value !== null) {
                $description = get_string('privacy:preference:' . $name, 'qtype_unichem');
                $value = $name === 'enforcesigfigs' ? transform::yesno($value) : $value;
                writer::export_user_preference('qtype_unichem', $name, $value, $description);
            }
        }
    }
}
