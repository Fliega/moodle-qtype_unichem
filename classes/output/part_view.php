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

use qtype_unichem\local\mode\item_result;
use qtype_unichem\local\mode\result;

/**
 * Template data of one part of a task.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class part_view {
    /** @var array<string, class-string<part_view>> Views by the type of the part. */
    public const VIEWS = [
        'cells' => quantity_task::class, 'equation' => equation_task::class, 'lewis' => lewis_task::class,
        'drawing' => drawing_task::class, 'steps' => steps_task::class, 'spectra' => spectra_task::class,
        'titration' => titration_task::class, 'complex' => complex_task::class, 'field' => field_task::class,
        'profile' => profile_task::class, 'dataset' => dataset_task::class, 'gas' => gas_task::class,
    ];

    /**
     * Constructor.
     *
     * @param array $task Part of the task from the mode, without the key.
     * @param string $prefix Start of the names of the fields on the page.
     * @param string[] $response Answer.
     * @param bool $readonly Whether the fields are locked.
     * @param result|null $result Result, if students may see which answers are right.
     */
    final public function __construct(
        /** @var array Part of the task from the mode. */
        protected readonly array $task,
        /** @var string Start of the names of the fields on the page. */
        private readonly string $prefix,
        /** @var array<string, string> Answer. */
        private readonly array $response,
        /** @var bool Whether the fields are locked. */
        private readonly bool $readonly,
        /** @var result|null Result, if it may be shown. */
        private readonly ?result $result,
    ) {
    }

    /**
     * Name of the template.
     *
     * @return string
     */
    abstract public function get_template(): string;

    /**
     * Data for the template.
     *
     * @param \qtype_unichem_renderer $renderer Renderer.
     * @return array
     */
    abstract public function export_for_template(\qtype_unichem_renderer $renderer): array;

    /**
     * Result of an item.
     *
     * @param string $id Id of the item.
     * @return item_result|null Null if it may not be shown.
     */
    private function get_item(string $id): ?item_result {
        return $this->result?->items[$id] ?? null;
    }

    /**
     * Data of a field.
     *
     * @param string $field Name of the field in the answer.
     * @param string $id Id of the item it belongs to.
     * @return array
     */
    protected function export_input(string $field, string $id): array {
        $name = $this->prefix . $field;
        $item = $this->get_item($id);
        return [
            'name' => $name,
            'id' => $name . '_id',
            'value' => $this->response[$field] ?? '',
            'readonly' => $this->readonly,
            'stateclass' => $item === null
                ? '' : \question_state::graded_state_for_fraction($item->fraction)->get_feedback_class(),
        ];
    }

    /**
     * Data of a field with choices.
     *
     * @param string $field Name of the field in the answer.
     * @param string $id Id of the item it belongs to.
     * @param string[] $options Texts by value.
     * @param string $nothing Language string of the empty choice.
     * @return array Data for the template qtype_unichem/select_input.
     */
    protected function export_select(string $field, string $id, array $options, string $nothing = 'choose'): array {
        $input = $this->export_input($field, $id) + ['nothing' => get_string($nothing, 'qtype_unichem')];
        $input['options'] = [];
        foreach ($options as $value => $text) {
            $input['options'][] = ['value' => $value, 'text' => $text, 'selected' => (string)$value === $input['value']];
        }
        return $input;
    }

    /**
     * Data of a question for a number in a table.
     *
     * @param array $question Question from the mode with id, label, field and unit.
     * @param \qtype_unichem_renderer $renderer Renderer.
     * @return array Data for the template qtype_unichem/quantity_input, with label.
     */
    protected function export_question(array $question, \qtype_unichem_renderer $renderer): array {
        return $this->export_input($question['field'], $question['id']) + [
            'label' => $question['label'], 'unit' => $question['unit'], 'needsunit' => false,
            'icon' => $this->export_icon($question['id'], $renderer),
        ];
    }

    /**
     * Data of single questions below a part.
     *
     * @param array[] $questions Questions from the mode with id, label, field, options and unit.
     * @param \qtype_unichem_renderer $renderer Renderer.
     * @return array[] Data for the template qtype_unichem/questions.
     */
    protected function export_questions(array $questions, \qtype_unichem_renderer $renderer): array {
        return array_map(function (array $question) use ($renderer): array {
            ['id' => $id, 'field' => $field, 'options' => $options] = $question;
            $input = $options === null
                ? $this->export_input($field, $id)
                    + ['unit' => $question['unit'], 'needsunit' => $question['needsunit'] ?? false, 'icon' => '']
                : $this->export_select($field, $id, array_map(formula::to_unicode(...), $options));
            return [
                'label' => formula::to_unicode($question['label']),
                'id' => $input['id'],
                'select' => $options === null ? null : $input,
                'number' => $options === null ? $input : null,
                'icon' => $this->export_icon($id, $renderer),
            ];
        }, $questions);
    }

    /**
     * Icon for the result of an item.
     *
     * @param string $id Id of the item.
     * @param \qtype_unichem_renderer $renderer Renderer.
     * @return string HTML, empty if the result may not be shown.
     */
    protected function export_icon(string $id, \qtype_unichem_renderer $renderer): string {
        $item = $this->get_item($id);
        return $item === null ? '' : $renderer->feedback_icon($item->fraction);
    }
}
