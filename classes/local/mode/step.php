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

use qtype_unichem\local\molecule\arrow_graph;
use qtype_unichem\local\molecule\canonicalizer;
use qtype_unichem\local\molecule\drawing;
use qtype_unichem\local\molecule\electrons;
use qtype_unichem\local\molecule\molecule;
use qtype_unichem\local\molecule\molecule_exception;
use qtype_unichem\local\molecule\reagent;
use qtype_unichem\local\molecule\work_budget;

/**
 * One step of a mechanism or a synthesis: arrows on a given structure, a structure, or both.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class step {
    /** @var int Largest structure that errors are carried forward from, as many products of a large one take long to compare. */
    private const MAX_CARRIED = 60;

    /** @var string Students draw arrows on a structure that is given. */
    public const ARROWS = 'arrows';

    /** @var string Students draw a structure. */
    public const STRUCTURE = 'structure';

    /** @var string Students draw a structure and the arrows on it. */
    public const BOTH = 'both';

    /** @var verdict[] Results that only arrows can have. */
    private const ARROW_VERDICTS = [
        verdict::ARROWHEADS, verdict::REVERSED, verdict::NOELECTRONS, verdict::OCTET, verdict::PARTIAL, verdict::ARROWS,
    ];

    /**
     * Constructor.
     *
     * @param array $data Entry in the definition that passed {@see step_validator::validate()}.
     * @param int $number Number of the step, from 1.
     * @param settings $settings Grading settings.
     */
    public function __construct(
        /** @var array Entry in the definition. */
        private readonly array $data,
        /** @var int Number of the step. */
        public readonly int $number,
        /** @var settings Grading settings. */
        private readonly settings $settings,
    ) {
    }

    /**
     * Id of the item. Ids of cells start with a letter.
     *
     * @return string
     */
    public function get_id(): string {
        return '_step' . $this->number;
    }

    /**
     * Name of the field.
     *
     * @return string
     */
    public function get_field(): string {
        return 'st_' . $this->number;
    }

    /**
     * What students do.
     *
     * @return string One of the constants.
     */
    public function get_task(): string {
        return $this->data['task'] ?? self::STRUCTURE;
    }

    /**
     * Name for students.
     *
     * @return string
     */
    public function get_label(): string {
        $name = trim($this->data['name'] ?? '');
        $label = get_string('stepnumber', 'qtype_unichem', $this->number);
        return $name === '' ? $label : get_string('stepname', 'qtype_unichem', ['step' => $label, 'name' => $name]);
    }

    /**
     * Feedback of the author.
     *
     * @return string
     */
    public function get_feedback(): string {
        return $this->data['feedback'] ?? '';
    }

    /**
     * Drawing of the key.
     *
     * @return drawing
     */
    public function get_key(): drawing {
        $key = structure_judge::read_drawing($this->data['structures'][0]);
        return $this->get_task() === self::STRUCTURE ? $key->with_arrows([]) : $key;
    }

    /**
     * Data for showing the step, without the key.
     *
     * @return array
     */
    public function export_task(): array {
        $initial = match (true) {
            $this->get_task() === self::ARROWS => $this->get_key()->with_arrows([])->to_json(),
            isset($this->data['initial_canvas']) => drawing::from_data($this->data['initial_canvas'])->with_arrows([])->to_json(),
            default => '',
        };
        return [
            'name' => $this->get_label(),
            'reagents' => trim($this->data['reagents'] ?? ''),
            'field' => $this->get_field(),
            'id' => $this->get_id(),
            'initial' => $initial,
            'tools' => $this->get_task(),
            'width' => $this->settings->canvaswidth,
            'height' => $this->settings->canvasheight,
            'warnvalence' => $this->settings->valencelinter === settings::VALENCE_WARN,
        ];
    }

    /**
     * Whether nothing was drawn.
     *
     * @param string $answer Answer.
     * @return bool
     */
    public function is_blank(string $answer): bool {
        $needed = $this->get_task() === self::ARROWS ? 'arrows' : 'atoms';
        $data = json_decode($answer, true, 8);
        return $answer === '' || (is_array($data) && isset($data['atoms']) && ($data[$needed] ?? []) === []);
    }

    /**
     * Read an answer. If the structure is given, only the arrows are taken from it.
     *
     * @param string $answer Answer.
     * @return drawing
     * @throws molecule_exception If it cannot be read.
     */
    private function read_answer(string $answer): drawing {
        if ($this->get_task() !== self::ARROWS) {
            return drawing::from_json($answer);
        }
        if (strlen($answer) > drawing::MAX_SIZE) {
            throw new molecule_exception('toolong', drawing::MAX_SIZE);
        }
        $arrows = json_decode($answer, true, 8)['arrows'] ?? null;
        return drawing::from_data(['arrows' => $arrows] + $this->get_key()->to_data());
    }

    /**
     * What keeps an answer from being complete.
     *
     * @param string $answer Answer.
     * @return string Message for students; empty if the answer is complete.
     */
    public function get_validation_error(string $answer): string {
        $error = '';
        if ($this->is_blank($answer)) {
            $error = get_string($this->get_task() === self::ARROWS ? 'pleasedrawarrows' : 'pleasedraw', 'qtype_unichem');
        } else {
            try {
                $drawing = $this->read_answer($answer);
                $drawing->to_molecule($this->settings->enforcestereo && $this->get_task() !== self::ARROWS);
                if ($this->get_task() === self::BOTH && !$drawing->arrows) {
                    $error = get_string('pleasedrawarrows', 'qtype_unichem');
                }
            } catch (molecule_exception $e) {
                $error = $e->getMessage();
            }
        }
        return $error === '' ? '' : get_string('steperror', 'qtype_unichem', ['number' => $this->number, 'error' => $error]);
    }

    /**
     * Grade an answer.
     *
     * @param string $answer Answer.
     * @param string|null $before Answer to the step before, null if errors are not carried forward from it.
     * @param work_budget $budget Limit for the work on the answers to all steps.
     * @return item_result
     */
    public function grade(string $answer, ?string $before, work_budget $budget): item_result {
        [$verdict, $fraction, $text, $mistake] = [verdict::BLANK, 0.0, '', null];
        if (!$this->is_blank($answer)) {
            try {
                $drawing = $this->read_answer($answer);
                $text = $this->describe($drawing, $budget);
                [$verdict, $fraction] = $this->judge($drawing, $budget);
                if ($fraction < 1) {
                    [$verdict, $fraction] = $this->carry_forward($drawing, $before, $budget) ?? [$verdict, $fraction];
                    $mistake = $fraction < 1 ? $this->find_misconception($drawing, $budget) : null;
                }
            } catch (molecule_exception $e) {
                [$verdict, $fraction, $text] = [verdict::UNUSABLE, 0.0, get_string('unreadabledrawing', 'qtype_unichem')];
            }
        }
        return new item_result(
            $this->get_id(),
            $this->get_label(),
            (float)($this->data['weight'] ?? 1),
            $fraction,
            $verdict !== verdict::BLANK,
            $mistake?->get_code() ?? $verdict->value,
            $verdict->description(),
            $text,
            $mistake?->get_feedback() ?? ''
        );
    }

    /**
     * What is needed to show how an answer differs from the key.
     *
     * @param string $answer Drawing as JSON.
     * @return array As in {@see part_base::export_comparison()}, empty without an answer that can be read.
     */
    public function export_comparison(string $answer): array {
        if ($this->is_blank($answer)) {
            return [];
        }
        try {
            $rights = structure_judge::get_right_drawings($this->data['structures'], $this->data['resonance'] ?? false);
            return [
                'rights' => $rights, 'answer' => $this->read_answer($answer)->to_json(),
                'arrows' => $this->get_task() !== self::STRUCTURE,
            ];
        } catch (molecule_exception $e) {
            return [];
        }
    }

    /**
     * An answer in one line.
     *
     * @param drawing $drawing Answer or key.
     * @param work_budget $budget Limit for the work on the answer.
     * @return string
     * @throws molecule_exception If it is too complex.
     */
    public function describe(drawing $drawing, work_budget $budget = new work_budget()): string {
        if ($this->get_task() === self::ARROWS) {
            return $drawing->describe_arrows();
        }
        $smiles = canonicalizer::canonicalise($drawing->to_molecule(false), true, $budget)->smiles;
        return $drawing->arrows && $this->get_task() === self::BOTH ? $smiles . '; ' . $drawing->describe_arrows() : $smiles;
    }

    /**
     * Check a drawing.
     *
     * @param drawing $drawing Drawing.
     * @param work_budget $budget Limit for the work on the answer.
     * @return array Verdict and the fraction earned.
     * @throws molecule_exception If it is too complex.
     */
    private function judge(drawing $drawing, work_budget $budget): array {
        if ($this->get_task() === self::ARROWS) {
            return $this->judge_arrows($drawing, $budget);
        }
        $judge = new structure_judge($this->data['structures'], $this->settings, $this->data['resonance'] ?? false, $budget);
        $verdict = $judge->judge($drawing->to_molecule(false));
        if ($this->get_task() === self::STRUCTURE) {
            return [$verdict, $verdict->fraction()];
        }
        [$arrows, $fraction] = $this->judge_arrows($drawing, $budget);
        return [$verdict === verdict::CORRECT ? $arrows : $verdict, ($verdict->fraction() + $fraction) / 2];
    }

    /**
     * Check the arrows of a drawing.
     *
     * @param drawing $drawing Drawing.
     * @param work_budget $budget Limit for the work on the answer.
     * @return array Verdict and the fraction earned.
     * @throws molecule_exception If it is too complex.
     */
    private function judge_arrows(drawing $drawing, work_budget $budget): array {
        $graph = new arrow_graph($drawing, $budget);
        $count = count($drawing->arrows);
        $best = 0.0;
        $heads = $reversed = false;
        foreach ($this->data['structures'] as $structure) {
            $right = structure_judge::read_drawing($structure);
            $wanted = count($right->arrows);
            $rightgraph = new arrow_graph($right, $budget);
            // Arrows that are missing cost as much as arrows too many.
            $best = max($best, $graph->count_common($rightgraph) / max($wanted, $count));
            if ($best >= 1) {
                return [verdict::CORRECT, 1.0];
            }
            $heads = $heads || ($wanted === $count && $graph->count_common($rightgraph, false) === $count);
            $reversed = $reversed || $graph->has_reversed($rightgraph);
        }
        $verdict = match (true) {
            $heads => verdict::ARROWHEADS,
            $reversed => verdict::REVERSED,
            default => verdict::tryFrom(electrons::check_arrows($drawing) ?? '')
                ?? ($best > 0 ? verdict::PARTIAL : verdict::ARROWS),
        };
        return [$verdict, $best];
    }

    /**
     * Check a structure against the one that the reagent makes of the student's own structure in the step before.
     *
     * @param drawing $drawing Drawing.
     * @param string|null $before Answer to the step before, null if errors are not carried forward from it.
     * @param work_budget $budget Limit for the work on the answer.
     * @return array|null Verdict and the fraction earned, null if it does not fit.
     */
    private function carry_forward(drawing $drawing, ?string $before, work_budget $budget): ?array {
        if ($before === null || !isset($this->data['transform'])) {
            return null;
        }
        try {
            $start = drawing::from_json($before)->to_molecule(false);
            if (count($start->atoms) > self::MAX_CARRIED) {
                return null;
            }
            $verdict = self::compare_product(
                $this->data['transform'],
                $start,
                $drawing->to_molecule(false),
                $this->settings,
                $budget
            );
        } catch (molecule_exception $e) {
            return null;
        }
        return match (true) {
            $verdict === null || !$verdict->fraction() => null,
            $verdict === verdict::CORRECT => [verdict::CARRIED, 1.0],
            default => [$verdict, $verdict->fraction()],
        };
    }

    /**
     * Compare a structure with the product of a reaction.
     *
     * @param string $name Name of the reaction.
     * @param molecule $start Starting material.
     * @param molecule $answer Structure, with or without by-products.
     * @param settings $settings Grading settings.
     * @param work_budget $budget Limit for the work on the answer.
     * @return verdict|null Null if nothing reacts.
     * @throws molecule_exception If a structure is too complex.
     */
    public static function compare_product(
        string $name,
        molecule $start,
        molecule $answer,
        settings $settings,
        work_budget $budget = new work_budget(),
    ): ?verdict {
        $judge = new structure_judge([], $settings, false, $budget);
        $verdicts = [];
        foreach (reagent::apply($name, $start, $budget) as [$product, $others]) {
            $atoms = [];
            foreach ($answer->get_components() as $component) {
                if (!in_array(canonicalizer::canonicalise($component, true, $budget)->key, $others, true)) {
                    $atoms[] = $component;
                }
            }
            $verdicts[] = $judge->find_best([$product], count($atoms) === 1 ? $atoms[0] : $answer);
        }
        usort($verdicts, static fn(verdict $one, verdict $other): int => $other->fraction() <=> $one->fraction());
        return $verdicts[0] ?? null;
    }

    /**
     * Find the typical mistake in a drawing. For arrows, further wrong ones do not matter.
     *
     * @param drawing $drawing Drawing.
     * @param work_budget $budget Limit for the work on the answer.
     * @return misconception|null
     * @throws molecule_exception If it is too complex.
     */
    private function find_misconception(drawing $drawing, work_budget $budget): ?misconception {
        $list = $this->data['misconceptions'] ?? [];
        $molecule = $drawing->to_molecule(false);
        if ($this->get_task() === self::STRUCTURE) {
            return structure_judge::find_misconception($list, $molecule, $budget);
        }
        $graph = new arrow_graph($drawing, $budget);
        foreach ($list as $data) {
            $wrong = structure_judge::read_drawing($data['structure']);
            $found = $wrong->arrows
                ? $graph->count_common(new arrow_graph($wrong, $budget)) === count($wrong->arrows)
                : structure_judge::find_misconception([$data], $molecule, $budget) !== null;
            if ($found) {
                return new misconception($data);
            }
        }
        return null;
    }

    /**
     * All results that the step can have.
     *
     * @return array<string, possible_result> By their code.
     */
    public function get_outcomes(): array {
        $verdicts = match ($this->get_task()) {
            self::ARROWS => [verdict::CORRECT, ...self::ARROW_VERDICTS, verdict::UNUSABLE],
            self::BOTH => [...structure_judge::RANKS, verdict::VALENCE, ...self::ARROW_VERDICTS],
            default => [...structure_judge::RANKS, verdict::VALENCE],
        };
        if (isset($this->data['transform'])) {
            $verdicts[] = verdict::CARRIED;
        }
        $outcomes = [];
        foreach ($verdicts as $verdict) {
            $outcomes[$verdict->value] = $verdict;
        }
        foreach ($this->data['misconceptions'] ?? [] as $data) {
            [, $fraction] = $this->judge(structure_judge::read_drawing($data['structure']), new work_budget());
            $mistake = new misconception($data, $fraction);
            $outcomes[$mistake->get_code()] = $mistake;
        }
        return $outcomes;
    }
}
