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

use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(mobile::class)]
/**
 * Tests for the support of the Moodle App.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\output\mobile
 */
final class mobile_test extends \basic_testcase {
    public function test_get_question(): void {
        global $CFG;
        $addons = [];
        require(__DIR__ . '/../../db/mobile.php');
        $handler = $addons['qtype_unichem']['handlers']['unichem'];
        $this->assertSame('CoreQuestionDelegate', $handler['delegate']);
        $result = call_user_func([mobile::class, $handler['method']], []);
        $this->assertSame('main', $result['templates'][0]['id']);
        $this->assertStringContainsString('question.text', $result['templates'][0]['html']);
        $this->assertStringStartsWith('const texts = {"drawing":', $result['javascript']);
        $this->assertStringContainsString('componentInit', $result['javascript']);
    }
}
