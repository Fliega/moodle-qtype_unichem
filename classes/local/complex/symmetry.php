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

namespace qtype_unichem\local\complex;

/**
 * Symmetry groups of geometries and their names.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class symmetry {
    /** @var string[] Point groups that students can choose from. */
    public const GROUPS = [
        'C1', 'Cs', 'Ci', 'C2', 'C3', 'C4', 'C2v', 'C3v', 'C4v', 'Cinfv', 'C2h', 'C3h', 'C4h', 'D2', 'D3', 'D4', 'D2h', 'D3h',
        'D4h', 'Dinfh', 'D2d', 'D3d', 'S4', 'S6', 'T', 'Th', 'Td', 'O', 'Oh',
    ];

    /** @var array<string, operation[]> Operations by geometry. */
    private static array $operations = [];

    /**
     * All symmetry operations of the positions of a geometry.
     *
     * @param geometry $geometry Geometry.
     * @return operation[]
     */
    public static function get_operations(geometry $geometry): array {
        return self::$operations[$geometry->value] ??= self::generate($geometry);
    }

    /**
     * Combine the generators of a geometry until nothing new comes up.
     *
     * @param geometry $geometry Geometry.
     * @return operation[]
     */
    private static function generate(geometry $geometry): array {
        $generators = array_map(
            static fn(array $generator): operation => operation::rotation(...$generator),
            $geometry->get_generators()
        );
        $identity = operation::rotation([0.0, 0.0, 1.0], 0, false);
        $found = [$identity->get_key() => $identity];
        for ($queue = [$identity]; $queue;) {
            $last = array_shift($queue);
            foreach ($generators as $generator) {
                $next = $generator->after($last);
                if (!isset($found[$next->get_key()])) {
                    $found[$next->get_key()] = $queue[] = $next;
                }
            }
        }
        return array_values($found);
    }

    /**
     * Name of the point group with some operations.
     *
     * @param operation[] $operations All operations of the group.
     * @return string One of {@see symmetry::GROUPS}.
     */
    public static function get_group(array $operations): string {
        $orders = array_filter(array_map(static fn(operation $one): int => $one->get_rotation_order(), $operations));
        $reflections = count(array_filter($operations, static fn(operation $one): bool => $one->is_reflection()));
        $hasinversion = (bool)array_filter($operations, static fn(operation $one): bool => $one->is_inversion());
        $ischiral = count($orders) === count($operations);
        [$order, $rotations] = [max($orders), count($orders)];
        if (count(array_keys($orders, 3, true)) === 8) {
            return self::get_cubic_group($rotations === 24, $ischiral, $hasinversion);
        }
        if ($rotations === 1) {
            return $ischiral ? 'C1' : ($hasinversion ? 'Ci' : 'Cs');
        }
        // Without further axes across the main one, there are as many rotations as its order.
        if ($rotations === $order) {
            return match (true) {
                $ischiral => "C$order",
                $reflections === 0 => 'S' . (2 * $order),
                $reflections === 1 => "C{$order}h",
                default => "C{$order}v",
            };
        }
        return "D$order" . ($ischiral ? '' : ($reflections > $order ? 'h' : 'd'));
    }

    /**
     * Name of a group with several axes of order 3.
     *
     * @param bool $isfull Whether it has all rotations of an octahedron.
     * @param bool $ischiral Whether it has rotations only.
     * @param bool $hasinversion Whether it has an inversion.
     * @return string
     */
    private static function get_cubic_group(bool $isfull, bool $ischiral, bool $hasinversion): string {
        return ($isfull ? 'O' : 'T') . ($ischiral ? '' : ($isfull || $hasinversion ? 'h' : 'd'));
    }

    /**
     * Name of a point group for students.
     *
     * @param string $group One of {@see symmetry::GROUPS}.
     * @return string
     */
    public static function get_label(string $group): string {
        return str_replace('inf', "\u{221E}", $group);
    }
}
