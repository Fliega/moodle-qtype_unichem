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

/**
 * Template data of a spectrum or a curve in a diagram.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class plot {
    /** @var int Width in the units of the picture. */
    private const WIDTH = 800;

    /** @var array<string, string> Buttons with their language string and icon. */
    private const TOOLS = [
        'in' => ['plotzoomin', 'M9 5V13M5 9H13M13 13L18 18M9 2A7 7 0 1 0 9 16A7 7 0 1 0 9 2'],
        'out' => ['plotzoomout', 'M5 9H13M13 13L18 18M9 2A7 7 0 1 0 9 16A7 7 0 1 0 9 2'],
        'left' => ['plotleft', 'M13 3L6 10L13 17'],
        'right' => ['plotright', 'M7 3L14 10L7 17'],
        'all' => ['plotall', 'M2 7V2H7M13 2H18V7M18 13V18H13M7 18H2V13'],
    ];

    /**
     * Data for the template qtype_unichem/plot.
     *
     * @param string $id Id of the element.
     * @param string $label Description for screen readers.
     * @param array $plot Picture from the mode: kind, axis and what is drawn.
     * @param string $xlabel Name of the horizontal axis.
     * @param string $ylabel Name of the vertical axis, possibly empty.
     * @return array
     */
    public static function export(string $id, string $label, array $plot, string $xlabel, string $ylabel): array {
        $iscurve = $plot['kind'] === 'curve';
        $height = $iscurve ? 420 : 320;
        $config = ['xlabel' => $xlabel, 'ylabel' => $ylabel] + $plot + ['width' => self::WIDTH, 'height' => $height];
        $buttons = [];
        foreach ($iscurve ? [] : self::TOOLS as $action => [$string, $path]) {
            $buttons[] = ['action' => $action, 'label' => get_string($string, 'qtype_unichem'), 'path' => $path];
        }
        return [
            'id' => $id,
            'label' => $label,
            'width' => self::WIDTH,
            'height' => $height,
            'config' => json_encode($config, JSON_THROW_ON_ERROR),
            'buttons' => $buttons,
            'haszoom' => !$iscurve,
        ];
    }

    /**
     * Data of a titration curve.
     *
     * @param string $id Id of the element.
     * @param array $plot Picture from the mode.
     * @param string $unit Unit of the value: pH or V.
     * @return array
     */
    public static function export_titration(string $id, array $plot, string $unit): array {
        $label = get_string($plot['points'] ? 'titrationcurve' : 'titrationaxes', 'qtype_unichem');
        return self::export($id, $label, $plot, get_string('titrantvolume', 'qtype_unichem'), self::get_value_name($unit));
    }

    /**
     * Data of a picture that brings its description and the names of its axes.
     *
     * @param string $id Id of the element.
     * @param array $plot Picture from the mode, with label, xlabel and ylabel.
     * @return array
     */
    public static function export_labelled(string $id, array $plot): array {
        [$label, $xlabel, $ylabel] = array_map(formula::to_unicode(...), [$plot['label'], $plot['xlabel'], $plot['ylabel']]);
        return self::export($id, $label, $plot, $xlabel, $ylabel);
    }

    /**
     * Name of the value that is measured in a titration.
     *
     * @param string $unit Unit: pH or V.
     * @return string
     */
    public static function get_value_name(string $unit): string {
        return $unit === 'pH' ? 'pH' : get_string('potential', 'qtype_unichem');
    }
}
