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

namespace qtype_unichem\local\spectrum;

/**
 * Curve of a measured spectrum with evenly spaced points, small enough for the definition of a question.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class trace {
    /** @var int Largest number of points. */
    private const MAX_POINTS = 2000;

    /** @var int Largest height. */
    public const HEIGHT = 999;

    /**
     * Constructor.
     *
     * @param float $from Position of the first point.
     * @param float $to Position of the last point.
     * @param int[] $values Heights from 0 to {@see trace::HEIGHT}.
     */
    private function __construct(
        /** @var float Position of the first point. */
        public readonly float $from,
        /** @var float Position of the last point. */
        public readonly float $to,
        /** @var int[] Heights. */
        public readonly array $values,
    ) {
    }

    /**
     * Read a curve in a definition.
     *
     * @param mixed $data Entry with from, to and values, the heights as text with spaces between them.
     * @return self|null Null if it is not valid.
     */
    public static function from_data(mixed $data): ?self {
        if (!is_array($data) || array_diff(array_keys($data), ['from', 'to', 'values'])) {
            return null;
        }
        [$from, $to, $values] = [$data['from'] ?? null, $data['to'] ?? null, $data['values'] ?? null];
        $isplace = static fn(mixed $value): bool => (is_int($value) || is_float($value)) && abs($value) <= 100000;
        if (!$isplace($from) || !$isplace($to) || $from >= $to || !is_string($values)) {
            return null;
        }
        if (!preg_match('~^\d{1,3}(?: \d{1,3})++$~D', $values) || substr_count($values, ' ') >= self::MAX_POINTS) {
            return null;
        }
        return new self((float)$from, (float)$to, array_map('intval', explode(' ', $values)));
    }

    /**
     * Make a curve from measured points. Where there are too many, the highest and the lowest of neighbours stay.
     *
     * @param float[] $positions Positions.
     * @param float[] $heights Heights in the same order.
     * @return self|null Null if there are not enough different points.
     */
    public static function from_points(array $positions, array $heights): ?self {
        array_multisort($positions, SORT_ASC, SORT_NUMERIC, $heights);
        $count = count($positions);
        if ($count < 2 || $positions[0] === $positions[$count - 1] || min($heights) === max($heights)) {
            return null;
        }
        [$from, $to] = [$positions[0], $positions[$count - 1]];
        $values = self::resample($positions, $heights, $from, $to);
        [$low, $high] = [min($values), max($values)];
        $scale = self::HEIGHT / ($high - $low);
        $values = array_map(static fn(float $value): int => (int)round(($value - $low) * $scale), $values);
        return new self(round($from, 4), round($to, 4), $values);
    }

    /**
     * Heights at even distances.
     *
     * @param float[] $positions Positions, rising.
     * @param float[] $heights Heights.
     * @param float $from First position.
     * @param float $to Last position.
     * @return float[]
     */
    private static function resample(array $positions, array $heights, float $from, float $to): array {
        $pairs = intdiv(self::MAX_POINTS, 2);
        $groups = [];
        if (count($positions) > self::MAX_POINTS) {
            foreach ($positions as $index => $position) {
                $groups[min($pairs - 1, (int)floor(($position - $from) / ($to - $from) * $pairs))][] = $heights[$index];
            }
        }
        if (count($groups) === $pairs) {
            $values = [];
            for ($group = 0; $group < $pairs; $group++) {
                [$low, $high] = [min($groups[$group]), max($groups[$group])];
                $isfalling = array_search($high, $groups[$group], true) < array_search($low, $groups[$group], true);
                array_push($values, $isfalling ? $high : $low, $isfalling ? $low : $high);
            }
            return $values;
        }
        $count = min(self::MAX_POINTS, max(count($positions), 200));
        $values = [];
        $next = 1;
        for ($index = 0; $index < $count; $index++) {
            $place = $from + ($to - $from) * $index / ($count - 1);
            while ($next < count($positions) - 1 && $positions[$next] < $place) {
                $next++;
            }
            $width = $positions[$next] - $positions[$next - 1];
            $share = $width > 0 ? min(1.0, max(0.0, ($place - $positions[$next - 1]) / $width)) : 1.0;
            $values[] = $heights[$next - 1] + $share * ($heights[$next] - $heights[$next - 1]);
        }
        return $values;
    }

    /**
     * The curve as data for a definition.
     *
     * @return array
     */
    public function to_data(): array {
        return ['from' => $this->from, 'to' => $this->to, 'values' => implode(' ', $this->values)];
    }
}
