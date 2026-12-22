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
use qtype_unichem\local\studio\library;

#[CoversClass(check_definition::class)]
/**
 * Tests for the web service that checks tasks.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\external\check_definition
 */
final class check_definition_test extends \advanced_testcase {
    /**
     * Call the web service.
     *
     * @param string $definition Task and key as JSON.
     * @param string $rules Rules for random variants as JSON.
     * @return string[] Problems.
     */
    private function check(string $definition, string $rules): array {
        $context = \core\context\course::instance($this->getDataGenerator()->create_course()->id);
        return external_api::clean_returnvalue(
            check_definition::execute_returns(),
            check_definition::execute($context->id, $definition, $rules)
        )['errors'];
    }

    public function test_check(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $template = library::get('random_acid');
        $this->assertSame([], $this->check($template->get_definition_json(), $template->get_rules_json()));
        $this->assertNotEmpty($this->check($template->get_definition_json(), ''));
        $this->assertNotEmpty($this->check($template->get_definition_json(), '{'));
        $this->assertNotEmpty($this->check('', ''));
        $this->assertNotEmpty($this->check('{"mode": "structure"}', ''));
    }

    public function test_students_cannot_use_it(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $this->setUser($this->getDataGenerator()->create_and_enrol($course));
        $this->expectException(\required_capability_exception::class);
        check_definition::execute(\core\context\course::instance($course->id)->id, '{}', '');
    }
}
