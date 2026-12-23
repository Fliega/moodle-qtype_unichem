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

use html_writer;
use qtype_unichem\local\mode\item_result;
use qtype_unichem\local\mode\mode_base;
use qtype_unichem\local\mode\settings;
use qtype_unichem\local\molecule\comparison;
use qtype_unichem\local\molecule\drawing;
use qtype_unichem\local\molecule\molecule_exception;
use qtype_unichem\local\molecule\work_budget;

/**
 * The right answers, and how the student's own answers differ from them.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class key_view {
    /** @var int Largest width of a drawing that is shown next to another one. */
    private const PAIR_WIDTH = 440;

    /** @var int Largest height of such a drawing. */
    private const PAIR_HEIGHT = 320;

    /** @var int Largest number of atoms, bonds or arrows that a note names. */
    private const MAX_NAMES = 12;

    /** @var array<string, item_result> Results of the student by id, empty if there is no answer to compare. */
    private readonly array $results;

    /** @var array<string, array> Pictures to compare by id, see {@see mode_base::export_comparison()}. */
    private readonly array $pictures;

    /** @var work_budget Limit for the work on all pictures. */
    private readonly work_budget $budget;

    /**
     * Constructor.
     *
     * @param mode_base $task Task.
     * @param settings $settings Grading settings.
     * @param array|null $response Answer to compare, null for the key alone.
     */
    public function __construct(
        /** @var mode_base Task. */
        private readonly mode_base $task,
        /** @var settings Grading settings. */
        private readonly settings $settings,
        ?array $response = null,
    ) {
        $this->budget = new work_budget();
        $this->results = $response === null ? [] : $task->grade($response)->items;
        $this->pictures = $response === null ? [] : $task->export_comparison($response);
    }

    /**
     * Data for the template qtype_unichem/key.
     *
     * @param \qtype_unichem_renderer $renderer Renderer.
     * @return array
     */
    public function export(\qtype_unichem_renderer $renderer): array {
        $items = [];
        foreach ($this->task->export_key() as $key) {
            $result = $this->results[$key['id']] ?? null;
            $isdrawing = isset($key['drawing']);
            $iswrong = $result?->answered && $result->fraction < 1;
            $picture = $iswrong ? $this->pictures[$key['id']] ?? [] : [];
            $comparison = isset($picture['rights']) ? $this->compare_drawings($picture) : null;
            $comparison ??= isset($picture['complex']) ? self::compare_complexes($picture['complex']) : null;
            $items[] = [
                'label' => formula::to_html($key['label']),
                'answer' => $key['isformula'] ? formula::to_html($key['answer']) : s($key['answer']),
                'icon' => $result ? $renderer->feedback_icon($result->fraction) : '',
                'stateclass' => $result ? 'uch-compared ' . \question_state::graded_state_for_fraction($result->fraction)
                    ->get_feedback_class() : '',
                'own' => $iswrong && !$isdrawing ? $this->write_own($result, $key['isformula']) : '',
                'canvas' => $isdrawing && !$comparison ? $this->export_drawing($key['drawing'], $key['answer']) : null,
                'plot' => isset($key['plot']) ? self::export_plot($key['plot'], $this->pictures[$key['id']]['stops'] ?? []) : null,
                'picture' => isset($key['complex']) && !$comparison ? complex_picture::export_complex(...$key['complex']) : null,
                'comparison' => $comparison,
            ];
        }
        return ['items' => $items];
    }

    /**
     * The student's own answer in one line.
     *
     * @param item_result $result Result.
     * @param bool $isformula Whether the answer is a formula.
     * @return string HTML.
     */
    private function write_own(item_result $result, bool $isformula): string {
        return $isformula ? formula::to_html($result->answer) : s($result->answer);
    }

    /**
     * Data of a drawing by itself.
     *
     * @param string $drawing Drawing as JSON.
     * @param string $answer The answer in one line.
     * @return array
     */
    private function export_drawing(string $drawing, string $answer): array {
        return canvas::export(
            html_writer::random_id('uch-key'),
            get_string('structureshown', 'qtype_unichem', $answer),
            $drawing,
            $this->settings->canvaswidth,
            $this->settings->canvasheight
        );
    }

    /**
     * Data of a diagram.
     *
     * @param array $plot Diagram.
     * @param array[] $own States of the student's own energy profile, empty for other diagrams.
     * @return array
     */
    private static function export_plot(array $plot, array $own): array {
        $id = html_writer::random_id('uch-key');
        if (!isset($plot['label'])) {
            return plot::export_titration($id, $plot, $plot['unit']);
        }
        if ($own) {
            $plot = ['own' => $own, 'label' => get_string('compareprofile', 'qtype_unichem')] + $plot;
        }
        return plot::export_labelled($id, $plot) + ['hasown' => (bool)$own];
    }

    /**
     * Two complexes next to each other.
     *
     * @param array $complex Metal, geometry, tokens, right and marks, see {@see mode_base::export_comparison()}.
     * @return array
     */
    private static function compare_complexes(array $complex): array {
        ['metal' => $metal, 'geometry' => $geometry, 'marks' => $marks] = $complex;
        $export = static fn(array $tokens, string $label): array =>
            complex_picture::export_complex($metal, $geometry, $tokens, $marks, get_string($label, 'qtype_unichem'));
        return [
            'own' => ['picture' => $export($complex['tokens'], 'compareown'), 'canvas' => null],
            'right' => ['picture' => $export($complex['right'], 'compareright'), 'canvas' => null],
            'notes' => [get_string($marks ? 'comparesites' : 'comparenosites', 'qtype_unichem')],
            'legend' => $marks ? [['kind' => 'wrong', 'text' => get_string('comparesite', 'qtype_unichem')]] : [],
        ];
    }

    /**
     * Two drawings next to each other.
     *
     * @param array $picture Rights, answer and arrows, see {@see mode_base::export_comparison()}.
     * @return array|null Null if there is nothing to show.
     */
    private function compare_drawings(array $picture): ?array {
        try {
            $answer = drawing::from_json($picture['answer']);
            $found = comparison::find(
                $picture['rights'],
                $answer,
                $this->settings->enforcestereo,
                $picture['arrows'],
                $this->budget
            );
        } catch (molecule_exception $e) {
            return null;
        }
        $notes = $legend = [];
        $kinds = ['wrong' => [$found->wrong, $answer], 'missing' => [$found->missing, $found->right]];
        $kinds['turned'] = [['atoms' => $found->turned, 'bonds' => [], 'arrows' => []], $answer];
        $highlights = ['own' => [], 'right' => []];
        foreach ($found->is_unrelated() ? [] : $kinds as $kind => [$parts, $drawing]) {
            if (!array_filter($parts)) {
                continue;
            }
            $notes[] = get_string('compare' . $kind, 'qtype_unichem', self::name_parts($parts, $drawing));
            $legend[] = ['kind' => $kind, 'text' => get_string('comparelegend' . $kind, 'qtype_unichem')];
            $highlights[$kind === 'missing' ? 'right' : 'own'][] = ['kind' => $kind] + $parts;
        }
        return [
            'own' => ['canvas' => $this->export_half($answer, 'compareown', $highlights['own']), 'picture' => null],
            'right' => ['canvas' => $this->export_half($found->right, 'compareright', $highlights['right']), 'picture' => null],
            'notes' => $notes ?: [get_string('compareunrelated', 'qtype_unichem')],
            'legend' => $legend,
        ];
    }

    /**
     * Data of one of two drawings.
     *
     * @param drawing $drawing Drawing.
     * @param string $label Name of its language string.
     * @param array[] $highlights What to mark.
     * @return array
     */
    private function export_half(drawing $drawing, string $label, array $highlights): array {
        return canvas::export(
            html_writer::random_id('uch-key'),
            get_string($label, 'qtype_unichem'),
            $drawing->to_json(),
            min(self::PAIR_WIDTH, $this->settings->canvaswidth),
            min(self::PAIR_HEIGHT, $this->settings->canvasheight),
            numbers: true,
            highlights: $highlights
        );
    }

    /**
     * Name atoms, bonds and arrows, such as O3, C1–C2.
     *
     * @param int[][] $parts Lists atoms, bonds and arrows.
     * @param drawing $drawing Their drawing.
     * @return string
     */
    private static function name_parts(array $parts, drawing $drawing): string {
        $name = static fn(int $atom): string => $drawing->atoms[$atom]['element'] . ($atom + 1);
        $names = array_map($name, $parts['atoms']);
        foreach ($parts['bonds'] as $bond) {
            $names[] = $name($drawing->bonds[$bond]['from']) . "\u{2013}" . $name($drawing->bonds[$bond]['to']);
        }
        foreach ($parts['arrows'] as $arrow) {
            $names[] = $drawing->with_arrows([$drawing->arrows[$arrow]])->describe_arrows();
        }
        $more = count($names) - self::MAX_NAMES;
        $text = implode(', ', array_slice($names, 0, self::MAX_NAMES));
        return $more > 0 ? get_string('compareandmore', 'qtype_unichem', ['names' => $text, 'count' => $more]) : $text;
    }
}
