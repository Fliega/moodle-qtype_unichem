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

namespace qtype_unichem\local\recording;

/**
 * Recorded steps of a question attempt in order, with the answer after each of them.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class history {
    /**
     * Constructor.
     *
     * @param array[] $steps Time in milliseconds and record of each step, from the first to the last.
     */
    private function __construct(
        /** @var array[] Time in milliseconds and record of each step. */
        private readonly array $steps,
    ) {
    }

    /**
     * Load the steps of a question attempt.
     *
     * @param int $attemptid Id of the question attempt.
     * @return self
     */
    public static function load(int $attemptid): self {
        global $DB;
        return self::from_records($DB->get_records(recorder::TABLE, ['questionattemptid' => $attemptid], 'pageload, seq'));
    }

    /**
     * Put the steps into order.
     *
     * @param \stdClass[] $records Records ordered by page load and number.
     * @return self
     */
    public static function from_records(array $records): self {
        return new self(self::sort($records));
    }

    /**
     * Number of steps.
     *
     * @return int
     */
    public function count_moments(): int {
        return count($this->steps);
    }

    /**
     * Work out the answer after each step.
     *
     * The answers can be long, so there is only one moment at a time. Do not collect them.
     *
     * @return \Generator<int, moment> Steps from the first to the last, by their number from 1.
     */
    public function get_moments(): \Generator {
        $response = $next = [];
        foreach ($this->steps as $index => [$time, $record]) {
            $action = action::from($record->actiontype);
            $delta = delta::read($action, $record->delta);
            $after = $delta?->apply($response);
            yield $index + 1 => new moment(
                $action,
                $time,
                max(0, (int)$record->timereceived - intdiv($time, 1000)),
                $delta?->get_field(),
                $response,
                $after ?? $response,
                (int)$record->seq - ($next[$record->pageload] ?? 0),
                $after !== null
            );
            $response = $after ?? $response;
            $next[$record->pageload] = (int)$record->seq + 1;
        }
    }

    /**
     * Put steps into the order in which they happened.
     *
     * The time of a step depends a little on how long its request took. Within a page, only the numbers are reliable.
     *
     * @param \stdClass[] $records Records ordered by page load and number.
     * @return array[] Time in milliseconds and record of each step.
     */
    private static function sort(array $records): array {
        $steps = $latest = [];
        foreach ($records as $record) {
            $latest[$record->pageload] = max($latest[$record->pageload] ?? 0, (int)$record->eventtime);
            $steps[] = [$latest[$record->pageload], $record];
        }
        // Sorting keeps the order of steps with the same time.
        usort($steps, static fn(array $one, array $other): int => $one[0] <=> $other[0]);
        return $steps;
    }

    /**
     * The answer after a step.
     *
     * @param int $number Number of the step, from 1.
     * @return array<string, string> Empty if there are no steps.
     */
    public function get_response(int $number): array {
        $response = [];
        foreach ($this->get_moments() as $index => $moment) {
            $response = $moment->response;
            if ($index >= $number) {
                break;
            }
        }
        return $response;
    }

    /**
     * The answer after the last step.
     *
     * @return array<string, string>
     */
    public function get_last_response(): array {
        return $this->get_response($this->count_moments());
    }
}
