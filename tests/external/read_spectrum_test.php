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

#[CoversClass(read_spectrum::class)]
/**
 * Tests for the web service that reads spectra.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\external\read_spectrum
 */
final class read_spectrum_test extends \advanced_testcase {
    /**
     * Call the web service.
     *
     * @param string $text Contents of a JCAMP-DX file.
     * @return array
     */
    private function read(string $text): array {
        $context = \core\context\course::instance($this->getDataGenerator()->create_course()->id);
        return external_api::clean_returnvalue(
            read_spectrum::execute_returns(),
            read_spectrum::execute($context->id, $text)
        );
    }

    public function test_spectra(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $file = "##TITLE= Acetone\n##DATA TYPE= MASS SPECTRUM\n##PEAK TABLE= (XY..XY)\n43,100 58,25\n##END=";
        $result = $this->read($file);
        $this->assertSame('', $result['error']);
        $spectrum = json_decode($result['spectrum'], true);
        $this->assertSame(['MS', 'Acetone', 2], [$spectrum['type'], $spectrum['name'], count($spectrum['peaks'])]);
        foreach (['', 'CCO', '##TITLE= x'] as $text) {
            $result = $this->read($text);
            $this->assertSame('', $result['spectrum']);
            $this->assertNotSame('', $result['error']);
        }
    }

    public function test_error_names_the_type_as_in_the_file(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $result = $this->read("##TITLE= x\n##DATA TYPE= UV <220 nm\n##PEAK TABLE= (XY..XY)\n43,100 58,25\n##END=");
        $this->assertStringContainsStringIgnoringCase('UV <220 nm', $result['error']);
    }

    public function test_students_cannot_use_it(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $this->setUser($this->getDataGenerator()->create_and_enrol($course));
        $this->expectException(\required_capability_exception::class);
        read_spectrum::execute(\core\context\course::instance($course->id)->id, 'CC');
    }
}
