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

namespace qtype_unichem\local\recording;

use PHPUnit\Framework\Attributes\CoversClass;
use qtype_unichem\local\mode\definition;
use qtype_unichem\local\mode\settings;

#[CoversClass(history::class)]
#[CoversClass(moment::class)]
#[CoversClass(narrator::class)]
/**
 * Tests for the order of steps and their descriptions.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\recording\history
 * @covers     \qtype_unichem\local\recording\moment
 * @covers     \qtype_unichem\local\recording\narrator
 */
final class history_test extends \advanced_testcase {
    /**
     * Record of a step.
     *
     * @param string $pageload Name of the page view.
     * @param int $seq Number of the step.
     * @param int $time Time in milliseconds.
     * @param string $action What happened.
     * @param string $delta Change.
     * @return \stdClass
     */
    private static function record(string $pageload, int $seq, int $time, string $action, string $delta = '{}'): \stdClass {
        // Databases return numbers as strings.
        return (object)[
            'pageload' => $pageload, 'seq' => (string)$seq, 'eventtime' => (string)$time, 'timereceived' => '100',
            'actiontype' => $action, 'delta' => $delta,
        ];
    }

    public function test_order(): void {
        $history = history::from_records([
            self::record('page1', 0, 1000, 'open'),
            self::record('page1', 1, 5000, 'change', '{"field":"a","value":"1"}'),
            // The request before took longer, so this step seems to be earlier.
            self::record('page1', 2, 4900, 'change', '{"field":"a","value":"2"}'),
            self::record('page1', 3, 9000, 'leave'),
            self::record('page0', 0, 9500, 'open', '{"a":"2"}'),
            self::record('page0', 2, 9900, 'change', '{"field":"b","at":3,"cut":0,"put":"x","size":4}'),
        ]);
        $this->assertSame([1000, 5000, 5000, 9000, 9500, 9900], array_column($history->moments, 'time'));
        $this->assertSame(['a' => '1'], $history->moments[2]->before);
        $this->assertSame(['a' => '2'], $history->moments[2]->response);
        $this->assertSame([0, 0, 0, 0, 0, 1], array_column($history->moments, 'missing'));
        $this->assertSame([true, true, true, true, true, false], array_column($history->moments, 'isreadable'));
        $this->assertSame(['a' => '2'], $history->get_last_response());
        $this->assertSame(95, $history->moments[1]->delay);
        $this->assertSame([], history::from_records([])->get_last_response());
    }

    public function test_descriptions(): void {
        $narrator = new narrator(definition::starter()->make_mode(new settings()));
        $long = str_repeat('1', 200);
        $history = history::from_records([
            self::record('page1', 0, 1, 'open'),
            self::record('page1', 1, 2, 'change', '{"field":"c_final_ph","value":"2.68"}'),
            self::record('page1', 2, 3, 'change', '{"field":"c_final_ph","value":""}'),
            self::record('page1', 4, 4, 'change', '{"field":"unknown","value":"' . $long . '"}'),
            self::record('page1', 5, 5, 'leave'),
            self::record('page2', 0, 6, 'open', '{"c_final_ph":"7"}'),
            self::record('page2', 1, 7, 'change', '{"field":"c_final_ph","at":3,"cut":1,"put":"","size":2}'),
        ]);
        $texts = array_map($narrator->describe(...), $history->moments);
        $this->assertSame('Opened the page.', $texts[0]);
        $this->assertMatchesRegularExpression('~^.*pH.*: 2\.68$~', $texts[1]);
        $this->assertStringEndsWith(': emptied', $texts[2]);
        $this->assertSame('(Missing steps before this one: 1.) unknown: ' . str_repeat('1', 120) . "\u{2026}", $texts[3]);
        $this->assertSame('Left the page.', $texts[4]);
        $this->assertStringContainsString('differs', $texts[5]);
        $this->assertSame(get_string('stepunreadable', 'qtype_unichem'), $texts[6]);
    }
}
