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

use PHPUnit\Framework\Attributes\CoversClass;
use core_external\external_api;

#[CoversClass(read_structure::class)]
/**
 * Tests for the web service that draws structures.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\external\read_structure
 */
final class read_structure_test extends \advanced_testcase {
    /**
     * Call the web service.
     *
     * @param string $text SMILES or contents of a MOL file.
     * @return array
     */
    private function read(string $text): array {
        $context = \core\context\course::instance($this->getDataGenerator()->create_course()->id);
        return external_api::clean_returnvalue(
            read_structure::execute_returns(),
            read_structure::execute($context->id, $text)
        );
    }

    public function test_structures(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $result = $this->read(" CCO\n");
        $this->assertSame('', $result['error']);
        $this->assertSame(['C', 'C', 'O'], array_column(json_decode($result['drawing'], true)['atoms'], 'element'));
        foreach (['', 'C(', 'V3000', str_repeat('C', 200001)] as $text) {
            $result = $this->read($text);
            $this->assertSame('', $result['drawing']);
            $this->assertNotSame('', $result['error']);
        }
    }

    public function test_error_names_the_text_as_it_was_typed(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $element = '<b>';
        $mol = "\n\n\n  1  0  0  0  0  0  0  0  0  0999 V2000\n"
            . "    0.0000    0.0000    0.0000 $element 0  0  0  0  0  0  0  0  0  0  0  0\nM  END\n";
        $this->assertStringContainsString($element, $this->read($mol)['error']);
    }

    public function test_students_cannot_use_it(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $this->setUser($this->getDataGenerator()->create_and_enrol($course));
        $this->expectException(\required_capability_exception::class);
        read_structure::execute(\core\context\course::instance($course->id)->id, 'CC');
    }
}
