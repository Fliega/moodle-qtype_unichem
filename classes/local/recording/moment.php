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
 * State of an answer after one recorded step.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class moment {
    /**
     * Constructor.
     *
     * @param action $action What happened.
     * @param int $time When it happened, in milliseconds.
     * @param int $delay Seconds until the server knew.
     * @param string|null $field Field that changed, null if none did.
     * @param string[] $before Answer before.
     * @param string[] $response Answer after.
     * @param int $missing Number of steps before this one that never arrived.
     * @param bool $isreadable Whether the change could be applied. Otherwise the answer is the one before.
     */
    public function __construct(
        /** @var action What happened. */
        public readonly action $action,
        /** @var int When it happened, in milliseconds. */
        public readonly int $time,
        /** @var int Seconds until the server knew. */
        public readonly int $delay,
        /** @var string|null Field that changed, null if none did. */
        public readonly ?string $field,
        /** @var array<string, string> Answer before. */
        public readonly array $before,
        /** @var array<string, string> Answer after. */
        public readonly array $response,
        /** @var int Number of steps before this one that never arrived. */
        public readonly int $missing,
        /** @var bool Whether the change could be applied. */
        public readonly bool $isreadable,
    ) {
    }
}
