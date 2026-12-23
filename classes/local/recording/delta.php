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

use qtype_unichem\local\molecule\drawing;

/**
 * Change of an answer in one step.
 *
 * Long answers such as drawings are sent as the part that was replaced, with the length of the result as a check.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class delta {
    /** @var int Largest size in bytes. */
    public const MAX_SIZE = 100000;

    /** @var int Largest number of fields of a question. */
    private const MAX_FIELDS = 500;

    /** @var string[] Keys of a change that gives the whole answer. */
    private const WHOLE = ['field', 'value'];

    /** @var string[] Keys of a change that replaces a part. */
    private const PART = ['field', 'at', 'cut', 'put', 'size'];

    /**
     * Constructor.
     *
     * @param action $action What happened.
     * @param array $data Checked data.
     */
    private function __construct(
        /** @var action What happened. */
        public readonly action $action,
        /** @var array Checked data. */
        private readonly array $data,
    ) {
    }

    /**
     * Read the change of a step.
     *
     * @param action $action What happened.
     * @param string $json Data from the browser or the database.
     * @return self|null Null if it is not valid.
     */
    public static function read(action $action, string $json): ?self {
        $data = strlen($json) <= self::MAX_SIZE ? json_decode($json, true, 4) : null;
        $isvalid = is_array($data) && match ($action) {
            action::OPEN => self::is_answer($data),
            action::CHANGE => self::is_change($data),
            action::LEAVE => $data === [],
        };
        return $isvalid ? new self($action, $data) : null;
    }

    /**
     * Whether data is an answer: texts by the name of the field.
     *
     * @param array $data Data.
     * @return bool
     */
    private static function is_answer(array $data): bool {
        $texts = array_filter($data, 'is_string');
        return count($texts) === count($data) && count($data) <= self::MAX_FIELDS
            && count(array_filter(array_keys($data), self::is_field(...))) === count($data);
    }

    /**
     * Whether data is the change of one field.
     *
     * @param array $data Data.
     * @return bool
     */
    private static function is_change(array $data): bool {
        if (!self::is_field($data['field'] ?? null)) {
            return false;
        }
        if (self::has_keys($data, self::WHOLE)) {
            return is_string($data['value']);
        }
        if (!self::has_keys($data, self::PART) || !is_string($data['put'])) {
            return false;
        }
        $numbers = [$data['at'], $data['cut'], $data['size']];
        return !array_filter($numbers, static fn(mixed $number): bool => !is_int($number) || $number < 0);
    }

    /**
     * Whether data has certain keys and no others.
     *
     * @param array $data Data.
     * @param string[] $keys Keys.
     * @return bool
     */
    private static function has_keys(array $data, array $keys): bool {
        return count($data) === count($keys) && !array_diff($keys, array_keys($data));
    }

    /**
     * Whether a value can be the name of a field.
     *
     * @param mixed $name Value.
     * @return bool
     */
    private static function is_field(mixed $name): bool {
        return is_string($name) && preg_match('~^[a-zA-Z]\w{0,99}$~D', $name);
    }

    /**
     * The field that changed.
     *
     * @return string|null Null if it is not the change of a field.
     */
    public function get_field(): ?string {
        return $this->action === action::CHANGE ? $this->data['field'] : null;
    }

    /**
     * Apply the change to an answer.
     *
     * @param string[] $response Answer before.
     * @return array<string, string>|null Answer after, null if the change does not fit because steps are missing, or if the
     *     field becomes longer than any answer that is read.
     */
    public function apply(array $response): ?array {
        if ($this->action !== action::CHANGE) {
            return $this->action === action::OPEN ? $this->data : $response;
        }
        ['field' => $field] = $this->data;
        if (isset($this->data['value'])) {
            return [$field => $this->data['value']] + $response;
        }
        ['at' => $at, 'cut' => $cut, 'put' => $put, 'size' => $size] = $this->data;
        $before = $response[$field] ?? '';
        if ($at + $cut > strlen($before) || $size > drawing::MAX_SIZE) {
            return null;
        }
        $after = substr_replace($before, $put, $at, $cut);
        return strlen($after) === $size ? [$field => $after] + $response : null;
    }

    /**
     * The change as JSON for the database.
     *
     * @return string
     */
    public function to_json(): string {
        return json_encode((object)$this->data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
