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

namespace qtype_unichem\local\mode;

/**
 * A typical mistake that the author expects, with its own feedback.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class misconception implements possible_result {
    /** @var int Largest number for one item. */
    public const MAX = 20;

    /** @var string Start of the results in the response analysis. */
    private const PREFIX = 'm_';

    /** @var string[] Allowed keys in the definition. */
    private const KEYS = ['code', 'structure', 'feedback'];

    /**
     * Constructor.
     *
     * @param array $data Entry in the definition that passed {@see misconception::validate()}.
     * @param float $fraction Fraction that an answer with this mistake earns.
     */
    public function __construct(
        /** @var array Entry in the definition. */
        private readonly array $data,
        /** @var float Fraction earned. */
        private readonly float $fraction = 0.0,
    ) {
    }

    /**
     * Check the typical mistakes of an item, apart from their structures.
     *
     * @param mixed $list Entry in the definition.
     * @return bool
     */
    public static function validate(mixed $list): bool {
        if (!is_array($list) || !array_is_list($list) || count($list) > self::MAX) {
            return false;
        }
        $codes = [];
        foreach ($list as $data) {
            $valid = is_array($data) && !array_diff(array_keys($data), self::KEYS) && isset($data['structure'])
                && is_string($data['code'] ?? null) && preg_match('~^[a-zA-Z]\w{0,59}$~D', $data['code'])
                && part_base::is_text($data['feedback'] ?? '');
            if (!$valid) {
                return false;
            }
            $codes[] = strtolower($data['code']);
        }
        return count(array_unique($codes)) === count($codes);
    }

    /**
     * Name of the result in the response analysis. It cannot be the same as that of a {@see verdict}.
     *
     * @return string
     */
    public function get_code(): string {
        return self::PREFIX . $this->data['code'];
    }

    /**
     * Whether a result in the response analysis is a typical mistake.
     *
     * @param string $code Result.
     * @return bool
     */
    public static function is_code(string $code): bool {
        return str_starts_with($code, self::PREFIX);
    }

    /**
     * Code of the author for a typical mistake.
     *
     * @param string $code Result in the response analysis.
     * @return string
     */
    public static function strip_code(string $code): string {
        return substr($code, strlen(self::PREFIX));
    }

    /**
     * Feedback for students.
     *
     * @return string Possibly empty.
     */
    public function get_feedback(): string {
        return $this->data['feedback'] ?? '';
    }

    /**
     * The structure with this mistake.
     *
     * @return string|array SMILES or a drawing.
     */
    public function get_structure(): string|array {
        return $this->data['structure'];
    }

    #[\Override]
    public function fraction(): float {
        return $this->fraction;
    }

    #[\Override]
    public function description(): string {
        return get_string('misconception', 'qtype_unichem', $this->data['code']);
    }
}
