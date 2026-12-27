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

namespace qtype_unichem\local\studio;

use PHPUnit\Framework\Attributes\CoversClass;
use qtype_unichem\local\mode\settings;
use qtype_unichem\local\variant\template;

#[CoversClass(library::class)]
/**
 * Tests for the template library.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\local\studio\library
 */
final class library_test extends \basic_testcase {
    public function test_files(): void {
        $files = array_map(static fn(string $path): string => basename($path, '.json'), glob(__DIR__ . '/../../../library/*.json'));
        $this->assertSame([], array_diff($files, library::NAMES));
    }

    /**
     * Names of all entries.
     *
     * @return array<string, array{string}>
     */
    public static function name_provider(): array {
        return array_combine(library::NAMES, array_map(static fn(string $name): array => [$name], library::NAMES));
    }

    /**
     * Each entry can be saved as it is, and its key gets full marks, also with a check of the significant figures.
     *
     * @dataProvider name_provider
     * @param string $name Name of the entry.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('name_provider')]
    public function test_entry(string $name): void {
        $template = library::get($name);
        $this->assertSame([], template::find_errors($template->get_definition_json(), $template->get_rules_json()));
        $this->assertStringNotContainsString('[[', $template->get_definition_json());
        $task = $template->make($template->draw(1))->make_mode(new settings(enforcesigfigs: true));
        $this->assertEqualsWithDelta(1, $task->grade($task->get_correct_response())->fraction(), 1e-9);
    }

    /**
     * Ids reach the browser, so those of peaks and of points in a phase diagram must not name the answer.
     *
     * @dataProvider name_provider
     * @param string $name Name of the entry.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('name_provider')]
    public function test_ids_do_not_give_answers_away(string $name): void {
        $data = json_decode(library::get($name)->get_definition_json(), true);
        $ids = array_column(array_merge([], ...array_column($data['spectra'] ?? [], 'peaks')), 'peak_id');
        $ids = array_merge($ids, array_column($data['phase_diagram']['points'] ?? [], 'point_id'));
        $this->assertSame([], preg_grep('~^p\d+$~', $ids, PREG_GREP_INVERT));
    }

    public function test_export(): void {
        $entries = array_column(library::export(), null, 'name');
        $this->assertSame(library::NAMES, array_keys($entries));
        $this->assertSame('mechanism', $entries['random_synthesis']['mode']);
        $this->assertTrue($entries['random_synthesis']['israndom']);
        $this->assertFalse($entries['aspirin']['israndom']);
        $this->assertSame('Spectra, Structure to draw', $entries['elucidation']['contents']);
    }

    public function test_unknown_entry(): void {
        $this->expectException(\coding_exception::class);
        library::get('../version');
    }
}
