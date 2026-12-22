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
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(read_template::class)]
/**
 * Tests for the web service that returns templates.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\external\read_template
 */
final class read_template_test extends \advanced_testcase {
    public function test_read(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $context = \core\context\course::instance($this->getDataGenerator()->create_course()->id);
        $read = static fn(string $name): array => external_api::clean_returnvalue(
            read_template::execute_returns(),
            read_template::execute($context->id, $name)
        );
        $this->assertSame('structure', json_decode($read('aspirin')['definition'], true)['mode']);
        $this->assertSame('', $read('aspirin')['procedural']);
        $this->assertArrayHasKey('parameters', json_decode($read('random_acid')['procedural'], true));
        $this->expectException(\invalid_parameter_exception::class);
        $read('unknown');
    }

    public function test_students_cannot_use_it(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $this->setUser($this->getDataGenerator()->create_and_enrol($course));
        $this->expectException(\required_capability_exception::class);
        read_template::execute(\core\context\course::instance($course->id)->id, 'aspirin');
    }
}
