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

use qtype_unichem\local\mode\step;
use qtype_unichem\local\molecule\valence;

/**
 * Template data of a drawing area for structures.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class canvas {
    /** @var array[][] Tools by group, each with the language string of its name and its icon or text. */
    private const TOOLS = [
        'arrows' => [
            'arrow:full' => ['toolarrowfull', 'path' => 'M2 15C4 3 14 3 16 13M12 10L16 14L18.5 9'],
            'arrow:half' => ['toolarrowhalf', 'path' => 'M2 15C4 3 14 3 16 13M12 10L16 14'],
        ],
        'bonds' => [
            'bond:1' => ['bondsingle', 'path' => 'M3 17L17 3'],
            'bond:2' => ['bonddouble', 'path' => 'M2 14L14 2M6 18L18 6'],
            'bond:3' => ['bondtriple', 'path' => 'M1 13L13 1M4 16L16 4M7 19L19 7'],
            'bond:wedge' => ['bondwedge', 'path' => 'M3 17L14 2L18 6Z', 'filled' => true],
            'bond:dash' => ['bonddash', 'path' => 'M4 15L5 16M6 12L8 14M8 9L11 12M10 6L14 10M12 3L17 8'],
        ],
        'rings' => [
            'ring:6a' => [
                'toolbenzene', 'path' => 'M10 1L18 5.5V14.5L10 19L2 14.5V5.5ZM10 4.5L15 7.3M15 12.7L10 15.5M5 12.7V7.3',
            ],
            'ring:6' => ['toolring6', 'path' => 'M10 1L18 5.5V14.5L10 19L2 14.5V5.5Z'],
            'ring:5' => ['toolring5', 'path' => 'M10 2L18.5 8.2L15.3 18H4.7L1.5 8.2Z'],
        ],
        'atoms' => [
            'element:C' => ['toolelement', 'text' => 'C'],
            'element:N' => ['toolelement', 'text' => 'N'],
            'element:O' => ['toolelement', 'text' => 'O'],
            'element:S' => ['toolelement', 'text' => 'S'],
            'element:P' => ['toolelement', 'text' => 'P'],
            'element:F' => ['toolelement', 'text' => 'F'],
            'element:Cl' => ['toolelement', 'text' => 'Cl'],
            'element:Br' => ['toolelement', 'text' => 'Br'],
            'element:I' => ['toolelement', 'text' => 'I'],
            'charge:1' => ['toolplus', 'text' => '+'],
            'charge:-1' => ['toolminus', 'text' => "\u{2212}"],
        ],
        'edit' => [
            'select:' => ['toolmove', 'text' => null],
            'erase:' => ['toolerase', 'text' => null],
        ],
    ];

    /** @var string[] Groups of tools, and keys, that are only there if arrows can be drawn. */
    private const ONLY_ARROWS = ['arrows', 'arrowtools'];

    /** @var string[] Tools and keys that change the structure. */
    private const ONLY_STRUCTURE = ['bonds', 'rings', 'atoms', 'charge', 'join', 'apart', 'nudge', 'select:'];

    /** @var array<string, string> Names of the actions. */
    private const ACTIONS = ['undo' => 'undo', 'redo' => 'redo', 'clear' => 'startagain'];

    /** @var string[] Keys that are explained below the drawing area. */
    private const KEYS = [
        'arrowtools' => 'M K',
        'arrows' => '← ↑ → ↓',
        'bonds' => '1 2 3 W D',
        'atoms' => 'C N O S P F I B H L R',
        'charge' => '+ −',
        'rings' => 'A 6 5',
        'join' => 'J',
        'apart' => 'Shift + Enter',
        'nudge' => 'Shift + ← ↑ → ↓',
        'erase' => 'Del',
        'undo' => 'Ctrl + Z, Ctrl + Y',
    ];

    /**
     * Data for the template qtype_unichem/canvas.
     *
     * @param string $id Id of the element.
     * @param string $label Name of the drawing area for screen readers.
     * @param string $value Drawing as JSON, possibly empty.
     * @param int $width Width.
     * @param int $height Height.
     * @param string|null $name Name of the field for the drawing, null if it is not sent.
     * @param bool $readonly Whether the drawing can only be looked at.
     * @param bool $warn Whether atoms with too many bonds are marked.
     * @param string $initial Drawing to start with as JSON, possibly empty.
     * @param string $tools What can be drawn, a constant of {@see step}.
     * @param bool $numbers Whether the numbers of the atoms are shown.
     * @param array $highlights What to mark, each with kind (wrong, missing or turned) and lists of atoms, bonds and arrows.
     * @return array
     */
    public static function export(
        string $id,
        string $label,
        string $value,
        int $width,
        int $height,
        ?string $name = null,
        bool $readonly = true,
        bool $warn = false,
        string $initial = '',
        string $tools = step::STRUCTURE,
        bool $numbers = false,
        array $highlights = [],
    ): array {
        $config = [
            'width' => $width, 'height' => $height, 'readonly' => $readonly, 'warn' => $warn, 'initial' => $initial,
            'elements' => valence::export(), 'arrows' => $tools !== step::STRUCTURE, 'locked' => $tools === step::ARROWS,
            'numbers' => $numbers, 'highlights' => $highlights,
        ];
        return [
            'id' => $id,
            'label' => $label,
            'value' => $value,
            'name' => $name,
            'width' => $width,
            'height' => $height,
            'readonly' => $readonly,
            'config' => json_encode($config, JSON_THROW_ON_ERROR),
            'haselements' => !$readonly && $tools !== step::ARROWS,
            'help' => get_string($tools === step::ARROWS ? 'arrowhelp' : 'drawinghelp', 'qtype_unichem'),
            'groups' => $readonly ? [] : self::export_tools($tools),
            'keys' => $readonly ? [] : self::export_keys($tools),
        ];
    }

    /**
     * Names of the tools and keys that are left out.
     *
     * @param string $tools What can be drawn.
     * @return string[]
     */
    private static function get_hidden(string $tools): array {
        return match ($tools) {
            step::STRUCTURE => self::ONLY_ARROWS,
            step::ARROWS => self::ONLY_STRUCTURE,
            default => [],
        };
    }

    /**
     * Groups of buttons.
     *
     * @param string $shown What can be drawn.
     * @return array[]
     */
    private static function export_tools(string $shown): array {
        $groups = [];
        $hidden = array_flip(self::get_hidden($shown));
        $first = $shown === step::ARROWS ? 'arrow:full' : 'bond:1';
        foreach (array_diff_key(self::TOOLS, $hidden) as $group => $tools) {
            $buttons = [];
            foreach (array_diff_key($tools, $hidden) as $tool => $data) {
                $label = get_string($data[0], 'qtype_unichem', $data['text'] ?? '');
                $isfirst = $tool === $first;
                $buttons[] = [
                    'tool' => $tool, 'action' => '', 'label' => $label, 'path' => $data['path'] ?? '',
                    'filled' => $data['filled'] ?? false, 'text' => $data['text'] ?? $label, 'active' => $isfirst,
                ];
            }
            $groups[] = ['name' => $group, 'label' => get_string('tools' . $group, 'qtype_unichem'), 'buttons' => $buttons];
        }
        foreach (self::ACTIONS as $action => $string) {
            $label = get_string($string, 'qtype_unichem');
            $groups[count($groups) - 1]['buttons'][] = [
                'tool' => '', 'action' => $action, 'label' => $label, 'path' => '', 'filled' => false, 'text' => $label,
                'active' => false,
            ];
        }
        return $groups;
    }

    /**
     * Keys with what they do.
     *
     * @param string $shown What can be drawn.
     * @return array[]
     */
    private static function export_keys(string $shown): array {
        $keys = [];
        foreach (array_diff_key(self::KEYS, array_flip(self::get_hidden($shown))) as $name => $key) {
            $keys[] = ['key' => $key, 'text' => get_string('key' . $name, 'qtype_unichem')];
        }
        return $keys;
    }
}
