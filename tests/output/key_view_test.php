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
use qtype_unichem\local\mode\settings;
use qtype_unichem\local\molecule\drawing_maker;
use qtype_unichem\local\molecule\smiles_parser;
use qtype_unichem\local\studio\library;

#[CoversClass(key_view::class)]
/**
 * Tests for showing right answers next to the answers of a student.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem\output\key_view
 */
final class key_view_test extends \advanced_testcase {
    /**
     * Export the key of a template with an answer.
     *
     * @param string $name Name of the template.
     * @param array|null $changes Changes to the right answer, null for the key alone.
     * @return array[] Items for the template qtype_unichem/key.
     */
    private function export(string $name, ?array $changes): array {
        global $PAGE;
        $PAGE->set_url('/');
        $template = library::get($name);
        $settings = new settings();
        $task = $template->make($template->draw(1))->make_mode($settings);
        $response = $changes === null ? null : $changes + $task->get_correct_response();
        return (new key_view($task, $settings, $response))->export($PAGE->get_renderer('qtype_unichem'))['items'];
    }

    public function test_every_template(): void {
        foreach (library::NAMES as $name) {
            $items = $this->export($name, []);
            $this->assertSame([], array_filter(array_column($items, 'own')), $name);
            $this->assertSame([], array_filter(array_column($items, 'comparison')), $name);
            $this->assertSame(['uch-compared correct'], array_values(array_unique(array_column($items, 'stateclass'))), $name);
            $this->assertSame([''], array_values(array_unique(array_column($this->export($name, null), 'stateclass'))), $name);
        }
    }

    public function test_wrong_values(): void {
        $items = $this->export('weak_acid', ['c_final_ph' => '<b>3.1']);
        $last = end($items);
        $this->assertSame('&lt;b&gt;3.1', $last['own']);
        $this->assertStringContainsString('incorrect', $last['stateclass']);
        $this->assertCount(1, array_filter(array_column($items, 'own')));
        $items = $this->export('weak_acid', ['c_final_ph' => '']);
        $this->assertSame('', end($items)['own']);
    }

    public function test_structures(): void {
        $draw = static fn(string $smiles): string => drawing_maker::make(smiles_parser::parse($smiles))->to_json();
        $item = $this->export('stereocentre', ['answer' => $draw('C[C@H](O)CC')])[0];
        $this->assertNull($item['canvas']);
        $this->assertSame(['Other configuration, or none: C2'], $item['comparison']['notes']);
        $config = json_decode($item['comparison']['own']['canvas']['config'], true);
        $this->assertSame([['kind' => 'turned', 'atoms' => [1], 'bonds' => [], 'arrows' => []]], $config['highlights']);
        $item = $this->export('stereocentre', ['answer' => $draw('C[C@@H](N)CC')])[0];
        $this->assertStringContainsString('N3', $item['comparison']['notes'][0]);
        $this->assertStringContainsString('O3', $item['comparison']['notes'][1]);
        $item = $this->export('stereocentre', ['answer' => $draw('[Na+]')])[0];
        $this->assertSame([], $item['comparison']['legend']);
        $this->assertStringContainsString('little in common', $item['comparison']['notes'][0]);
        $this->assertNull($this->export('stereocentre', ['answer' => 'no drawing'])[0]['comparison']);
    }

    public function test_complexes(): void {
        $item = $this->export('cisplatin', ['cx_1' => 'Cl^-', 'cx_2' => 'NH3', 'cx_3' => 'Cl^-', 'cx_4' => 'NH3'])[0];
        $own = json_decode($item['comparison']['own']['picture']['config'], true);
        $right = json_decode($item['comparison']['right']['picture']['config'], true);
        $this->assertCount(2, $own['marks']);
        $this->assertSame($own['marks'], $right['marks']);
        $this->assertNotSame('', $item['own']);
        // The right complex, but turned.
        $turned = ['cx_1' => 'NH3', 'cx_2' => 'Cl^-', 'cx_3' => 'Cl^-', 'cx_4' => 'NH3'];
        $this->assertNull($this->export('cisplatin', $turned)[0]['comparison']);
    }

    public function test_profiles(): void {
        $items = $this->export('energy_profile', ['ep_p_ts1' => '60']);
        $this->assertTrue(end($items)['plot']['hasown']);
        $this->assertSame(60, (int)json_decode(end($items)['plot']['config'], true)['own'][1]['energy']);
    }
}
