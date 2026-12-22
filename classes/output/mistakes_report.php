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
 * Tables with the typical mistakes in a quiz.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class mistakes_report {
    /**
     * Constructor.
     *
     * @param array $report Report, see {@see \qtype_unichem\local\report\mistakes::get()}.
     */
    public function __construct(
        /** @var array Report. */
        private readonly array $report,
    ) {
    }

    /**
     * Rows of the table, one for each mistake in each part of a question.
     *
     * @return array[] With question, part, code, text, count, answered and share.
     */
    public function get_rows(): array {
        $rows = [];
        foreach ($this->report['questions'] as $question) {
            foreach ($question['parts'] as $part) {
                foreach ($part['mistakes'] as $mistake) {
                    $rows[] = [
                        'question' => $question['name'],
                        'part' => formula::to_unicode($part['label']),
                        'code' => $mistake['code'],
                        'text' => $mistake['text'],
                        'count' => $mistake['count'],
                        'answered' => $part['answered'],
                        'share' => format_float(100 * $mistake['count'] / $part['answered'], 0) . '%',
                    ];
                }
            }
        }
        return $rows;
    }

    /**
     * Names of the columns.
     *
     * @return array<string, string>
     */
    public static function get_columns(): array {
        $columns = [];
        foreach (['question', 'part', 'code', 'text', 'count', 'answered', 'share'] as $name) {
            $columns[$name] = get_string('mistakes' . $name, 'qtype_unichem');
        }
        return $columns;
    }

    /**
     * Rows for a file. Texts that a spreadsheet would run as a formula are marked as texts.
     *
     * @return array[]
     */
    public function get_file_rows(): array {
        return array_map(static fn(array $row): array => array_map(static fn(string|int $value): string|int =>
            is_string($value) && preg_match('~^[=+\-@\t\r]~', $value) ? "'" . $value : $value, $row), $this->get_rows());
    }

    /**
     * Data for the template qtype_unichem/mistakes.
     *
     * @return array
     */
    public function export_for_template(): array {
        $rows = $this->get_rows();
        return [
            'students' => $this->report['students'],
            'time' => userdate($this->report['time'], get_string('strftimedatetimeshort', 'langconfig')),
            'columns' => array_values(self::get_columns()),
            'rows' => $rows,
            'hasrows' => $rows !== [],
        ];
    }
}
