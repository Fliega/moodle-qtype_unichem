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

namespace qtype_unichem\local\report;

use core\hook\output\after_standard_main_region_html_generation;
use PHPUnit\Framework\Attributes\CoversClass;
use qtype_unichem\event\mistakes_viewed;
use qtype_unichem\hook_callbacks;
use qtype_unichem\output\mistakes_report;
use qtype_unichem\tests\quiz_attempts;

#[CoversClass(mistakes::class)]
#[CoversClass(mistakes_report::class)]
#[CoversClass(hook_callbacks::class)]
#[CoversClass(mistakes_viewed::class)]
/**
 * Tests for the report of typical mistakes.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\report\mistakes
 * @covers     \qtype_unichem\output\mistakes_report
 * @covers     \qtype_unichem\hook_callbacks
 * @covers     \qtype_unichem\event\mistakes_viewed
 */
final class mistakes_test extends \advanced_testcase {
    use quiz_attempts;

    /** @var string Mirror image of the right structure. */
    private const MIRROR = 'C[C@H](O)CC';

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->create_quiz();
    }

    /**
     * Let new students answer.
     *
     * @param string[] $answers Structures as SMILES.
     * @return \stdClass[] Students.
     */
    private function answer(array $answers): array {
        $students = [];
        foreach ($answers as $smiles) {
            $student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
            $this->finish_quiz_attempt($this->start_quiz_attempt((int)$student->id), $smiles);
            $students[] = $student;
        }
        return $students;
    }

    public function test_counts(): void {
        $quizid = (int)$this->quiz->id;
        $this->assertFalse(mistakes::has_questions($quizid));
        $this->assertSame([], mistakes::get($quizid, 0, true)['questions']);
        $students = $this->answer(['C[C@@H](O)CC', self::MIRROR, self::MIRROR, 'CCCCO', 'CCCCO', 'CCCCO', 'CC']);
        // A second attempt with the same mistake does not count again. One that is not finished does not count at all.
        $this->finish_quiz_attempt($this->start_quiz_attempt((int)$students[1]->id), self::MIRROR);
        $this->start_quiz_attempt((int)$students[0]->id);

        $this->assertTrue(mistakes::has_questions($quizid));
        $this->assertSame([], mistakes::get($quizid)['questions'], 'From the cache');
        $report = mistakes::get($quizid, 0, true);
        $this->assertSame(7, $report['students']);
        $this->assertCount(1, $report['questions']);
        [$part] = $report['questions'][0]['parts'];
        $this->assertSame(['(R)-butan-2-ol', 7], [$part['label'], $part['answered']]);
        $this->assertSame(['mirror', '', ''], array_column($part['mistakes'], 'code'));
        $this->assertSame([2, 3, 1], array_column($part['mistakes'], 'count'));
        $this->assertSame('Look at the priorities.', $part['mistakes'][0]['text']);
        $this->assertSame($report, mistakes::get($quizid));

        $group = $this->getDataGenerator()->create_group(['courseid' => $this->course->id]);
        foreach ([0, 1] as $index) {
            $this->getDataGenerator()->create_group_member(['groupid' => $group->id, 'userid' => $students[$index]->id]);
        }
        $report = mistakes::get($quizid, (int)$group->id);
        $this->assertSame(2, $report['students']);
        $this->assertSame([1], array_column($report['questions'][0]['parts'][0]['mistakes'], 'count'));
    }

    public function test_table(): void {
        $mistake = ['code' => 'mirror', 'text' => '=1+1', 'count' => 1];
        $part = ['label' => 'NO3^-', 'answered' => 3, 'mistakes' => [$mistake]];
        $question = ['name' => 'Nitrate', 'parts' => [$part, ['mistakes' => []] + $part]];
        $report = new mistakes_report(['time' => time(), 'students' => 4, 'questions' => [$question]]);
        $data = $report->export_for_template();
        $this->assertCount(1, $data['rows']);
        $this->assertSame(['Nitrate', '33%'], [$data['rows'][0]['question'], $data['rows'][0]['share']]);
        $this->assertSame(array_keys(mistakes_report::get_columns()), array_keys($data['rows'][0]));
        $this->assertSame("'=1+1", $report->get_file_rows()[0]['text']);
        $this->assertSame(1, $report->get_file_rows()[0]['count']);
    }

    /**
     * What is added to a page.
     *
     * @param string $pagetype Type of the page.
     * @return string HTML.
     */
    private function get_addition(string $pagetype): string {
        global $PAGE;
        $PAGE = new \moodle_page();
        $PAGE->set_url('/');
        $PAGE->set_cm(get_coursemodule_from_id('quiz', $this->quiz->cmid));
        $PAGE->set_pagetype($pagetype);
        $hook = new after_standard_main_region_html_generation($PAGE->get_renderer('core'));
        hook_callbacks::link_mistakes($hook);
        return $hook->get_output();
    }

    public function test_link(): void {
        $this->setAdminUser();
        $this->assertSame('', $this->get_addition('mod-quiz-report'));
        [$student] = $this->answer(['CC']);
        $this->setAdminUser();
        $this->assertStringContainsString('mistakes.php?id=' . $this->quiz->cmid, $this->get_addition('mod-quiz-report'));
        $this->assertSame('', $this->get_addition('mod-quiz-view'));
        $this->setUser($student);
        $this->assertSame('', $this->get_addition('mod-quiz-report'));
    }

    public function test_event(): void {
        $sink = $this->redirectEvents();
        mistakes_viewed::create(['context' => \context_module::instance($this->quiz->cmid)])->trigger();
        [$event] = $sink->get_events();
        $this->assertStringContainsString((string)$this->quiz->cmid, $event->get_description());
        $this->assertStringContainsString('mistakes.php', $event->get_url()->out());
        $this->assertNotEmpty(mistakes_viewed::get_name());
    }
}
