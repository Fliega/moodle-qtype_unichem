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

namespace qtype_unichem;

use PHPUnit\Framework\Attributes\CoversClass;
use qtype_unichem\local\mode\answer_subjects;
use qtype_unichem\local\variant\placeholder;
use qtype_unichem\output\canvas;
use qtype_unichem\output\complex_picture;
use qtype_unichem\output\complex_task;
use qtype_unichem\output\dataset_task;
use qtype_unichem\output\drawing_task;
use qtype_unichem\output\drawing_view;
use qtype_unichem\output\equation_task;
use qtype_unichem\output\field_task;
use qtype_unichem\output\gas_task;
use qtype_unichem\output\lewis_task;
use qtype_unichem\output\part_view;
use qtype_unichem\output\plot;
use qtype_unichem\output\profile_task;
use qtype_unichem\output\quantity_task;
use qtype_unichem\output\spectra_task;
use qtype_unichem\output\steps_task;
use qtype_unichem\output\titration_task;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/unichem/question.php');
require_once($CFG->dirroot . '/question/type/unichem/renderer.php');
require_once($CFG->dirroot . '/question/type/unichem/tests/helper.php');

#[CoversClass(\qtype_unichem_question::class)]
#[CoversClass(\qtype_unichem_renderer::class)]
#[CoversClass(answer_subjects::class)]
#[CoversClass(part_view::class)]
#[CoversClass(quantity_task::class)]
#[CoversClass(equation_task::class)]
#[CoversClass(lewis_task::class)]
#[CoversClass(drawing_task::class)]
#[CoversClass(drawing_view::class)]
#[CoversClass(steps_task::class)]
#[CoversClass(canvas::class)]
#[CoversClass(spectra_task::class)]
#[CoversClass(titration_task::class)]
#[CoversClass(plot::class)]
#[CoversClass(complex_task::class)]
#[CoversClass(complex_picture::class)]
#[CoversClass(field_task::class)]
#[CoversClass(profile_task::class)]
#[CoversClass(dataset_task::class)]
#[CoversClass(gas_task::class)]
/**
 * Tests that answer a question through the question engine.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unichem_question
 * @covers     \qtype_unichem_renderer
 * @covers     \qtype_unichem\local\mode\answer_subjects
 * @covers     \qtype_unichem\output\part_view
 * @covers     \qtype_unichem\output\quantity_task
 * @covers     \qtype_unichem\output\equation_task
 * @covers     \qtype_unichem\output\lewis_task
 * @covers     \qtype_unichem\output\drawing_task
 * @covers     \qtype_unichem\output\drawing_view
 * @covers     \qtype_unichem\output\steps_task
 * @covers     \qtype_unichem\output\canvas
 * @covers     \qtype_unichem\output\spectra_task
 * @covers     \qtype_unichem\output\titration_task
 * @covers     \qtype_unichem\output\plot
 * @covers     \qtype_unichem\output\complex_task
 * @covers     \qtype_unichem\output\complex_picture
 * @covers     \qtype_unichem\output\field_task
 * @covers     \qtype_unichem\output\profile_task
 * @covers     \qtype_unichem\output\dataset_task
 * @covers     \qtype_unichem\output\gas_task
 */
final class walkthrough_test extends \qbehaviour_walkthrough_test_base {
    /**
     * Create a question.
     *
     * @param string $which Name in the test helper.
     * @param array $overrides Form data to change.
     * @return \qtype_unichem_question
     */
    private function make_question(string $which, array $overrides = []): \qtype_unichem_question {
        $this->setAdminUser();
        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $category = $generator->create_question_category();
        $record = $generator->create_question('unichem', $which, ['category' => $category->id] + $overrides);
        return \question_bank::load_question($record->id);
    }

    public function test_deferred_feedback_full_marks(): void {
        $this->start_attempt_at_question($this->make_question('ice'), 'deferredfeedback', 8);
        $this->render();
        $this->assertStringContainsString('CH<sub>3</sub>COOH', $this->currentoutput);
        foreach (['0.00211', '0.248', '2.68'] as $key) {
            $this->assertStringNotContainsString($key, $this->currentoutput);
        }

        $this->process_submission(\qtype_unichem_test_helper::CORRECT);
        $this->check_current_state(\question_state::$complete);
        $this->finish();
        $this->check_current_state(\question_state::$gradedright);
        $this->check_current_mark(8);
        $this->render();
        $this->assertStringContainsString('The right answers are:', $this->currentoutput);
        $this->assertStringContainsString('0.00211 M', $this->currentoutput);
    }

    public function test_partial_marks_and_feedback(): void {
        $this->start_attempt_at_question($this->make_question('ice', ['negativepenalty' => 0.5]), 'deferredfeedback', 8);
        // Eight weights in all: the pH counts two. Right, imprecise and wrong value, the rest blank.
        $this->process_submission(['c_final_ph' => '2.68', 'c_C_base' => '0.0021', 'c_E_acid' => '0.5']);
        $this->check_current_state(\question_state::$invalid);
        $this->finish();
        $this->check_current_state(\question_state::$gradedpartial);
        $this->check_current_mark(2 + 0.8 - 0.5);
        $this->render();
        $this->assertStringContainsString('wrong number of significant figures', $this->currentoutput);
        $this->assertStringContainsString('Incorrect value', $this->currentoutput);
        $this->assertStringContainsString('Not answered', $this->currentoutput);
    }

    public function test_nothing_answered(): void {
        $this->start_attempt_at_question($this->make_question('ice'), 'deferredfeedback', 1);
        $this->finish();
        $this->check_current_state(\question_state::$gaveup);
        $this->check_current_mark(null);
    }

    public function test_immediate_feedback_asks_for_a_readable_number(): void {
        $this->start_attempt_at_question($this->make_question('energy'), 'immediatefeedback', 1);
        $this->render();
        $this->assertStringContainsString('with unit', $this->currentoutput);
        $this->assertStringNotContainsString('kJ', $this->currentoutput);
        $this->process_submission(['c_ea' => '52.9 kjoule', '-submit' => 1]);
        $this->check_current_state(\question_state::$invalid);
        $this->render();
        $this->assertStringContainsString('with a known unit', $this->currentoutput);
        $this->process_submission(['c_ea' => '12.6 kcal/mol', '-submit' => 1]);
        $this->check_current_state(\question_state::$gradedright);
    }

    public function test_interactive_with_hint(): void {
        $this->start_attempt_at_question($this->make_question('energy'), 'interactive', 3);
        $this->process_submission(['c_ea' => '<b>5</b>', '-submit' => 1]);
        $this->check_current_state(\question_state::$invalid);
        $this->process_submission(['c_ea' => '5 kJ/mol', '-submit' => 1]);
        $this->check_current_state(\question_state::$todo);
        $this->render();
        $this->assertStringContainsString('Start with the change.', $this->currentoutput);
        $this->process_submission(['-tryagain' => 1]);
        $this->process_submission(['c_ea' => '52900 J/mol', '-submit' => 1]);
        $this->check_current_state(\question_state::$gradedright);
        $this->check_current_mark(2);
    }

    public function test_feedback_of_the_author(): void {
        $this->start_attempt_at_question($this->make_question('energy'), 'deferredfeedback', 1);
        $this->process_submission(['c_ea' => '52.9']);
        $this->finish();
        $this->check_current_state(\question_state::$gradedwrong);
        $this->render();
        $this->assertStringContainsString('The unit is missing', $this->currentoutput);
        $this->assertStringContainsString('Multiply the slope by R.', $this->currentoutput);
    }

    public function test_answers_are_escaped(): void {
        $this->start_attempt_at_question($this->make_question('energy'), 'deferredfeedback', 1);
        $this->process_submission(['c_ea' => '"><script>alert(1)</script>']);
        $this->render();
        $this->assertStringNotContainsString('<script>alert(1)', $this->currentoutput);
    }

    public function test_history_of_an_emptied_answer(): void {
        $this->start_attempt_at_question($this->make_question('energy'), 'deferredfeedback', 1);
        $this->process_submission(['c_ea' => '53 kJ/mol']);
        $this->process_submission(['c_ea' => '']);
        $this->finish();
        $this->check_current_state(\question_state::$gaveup);
        $this->displayoptions->history = \question_display_options::VISIBLE;
        $this->render();
        $this->assertStringContainsString('Saved: Activation energy: 53 kJ/mol', $this->currentoutput);
        $this->assertStringNotContainsString('{$a}', $this->currentoutput);
    }

    /**
     * Every example of the test helper.
     *
     * @return array
     */
    public static function kinds_provider(): array {
        $names = [
            'ice', 'energy', 'redox', 'lewis', 'butanol', 'mechanism', 'spectra', 'titration', 'complex', 'kinetics', 'profile',
            'gas', 'rate', 'variants',
        ];
        return array_combine($names, array_map(static fn(string $name): array => [$name], $names));
    }

    /**
     * Whatever a browser sends, the page can be shown and the attempt be finished.
     *
     * @dataProvider kinds_provider
     * @param string $which Example of the test helper.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('kinds_provider')]
    public function test_manipulated_answers(string $which): void {
        $this->start_attempt_at_question($this->make_question($which), 'deferredfeedback', 1);
        $names = array_keys($this->quba->get_question($this->slot)->get_expected_data());
        $atom = ['id' => 'a', 'element' => 'C', 'x' => 1e308, 'y' => null, 'charge' => 1e9];
        $answers = [
            '[', '[]', '{}', '"x"', 'null', '-1e999', 'NAN', '1e308 M', '1,5', '９９', "\u{0}\u{202e}", str_repeat('(', 3000),
            str_repeat('1,', 30000), str_repeat('C', 5000), str_repeat('[', 70000), '"><script>alert(1)</script>',
            json_encode(['atoms' => [$atom, $atom], 'bonds' => [['from' => 'a', 'to' => 'a', 'order' => 99]]]),
            json_encode(['atoms' => array_fill(0, 5000, $atom), 'bonds' => 'x', 'arrows' => [[1]]]),
        ];
        foreach ($answers as $answer) {
            $this->process_submission(array_fill_keys($names, $answer));
            $this->render();
            $this->assertStringNotContainsString('<script>alert', $this->currentoutput);
        }
        $this->finish();
        $this->render();
        $this->assertEqualsWithDelta(0, (float)$this->quba->get_question_mark($this->slot), 0.0001);
    }

    public function test_summary_and_classification(): void {
        $question = $this->make_question('energy');
        $question->start_attempt(new \question_attempt_step(), 1);
        $response = ['c_ea' => '53 kJ/mol'];
        $this->assertSame('Activation energy: 53 kJ/mol', $question->summarise_response($response));
        $this->assertNull($question->summarise_response([]));
        $this->assertSame('', $question->summarise_response(['c_ea' => ' ']));
        $this->assertFalse($question->is_gradable_response(['c_ea' => ' ']));
        $classified = $question->classify_response($response)['ea'];
        $this->assertSame('sigfigs', $classified->responseclassid);
        $this->assertSame(0.8, $classified->fraction);
        $this->assertNull($question->classify_response([])['ea']->responseclassid);

        $data = \question_bank::load_question_data($question->id);
        $possible = \question_bank::get_qtype('unichem')->get_possible_responses($data);
        $this->assertArrayHasKey('sigfigs', $possible['ea']);
        $this->assertArrayNotHasKey('blank', $possible['ea']);
    }

    public function test_equation_with_calculation(): void {
        $question = $this->make_question('redox');
        $this->start_attempt_at_question($question, 'deferredfeedback', 4);
        $this->render();
        $this->assertStringContainsString('MnO<sub>4</sub>', $this->currentoutput);
        $this->assertStringContainsString('If needed, add on either side: H<sup>+</sup>, H<sub>2</sub>O.', $this->currentoutput);
        $this->assertStringNotContainsString('half reactions', $this->currentoutput);
        $this->process_submission(['eq_l1' => '1', 'c_n' => '5']);
        $this->check_current_state(\question_state::$invalid);
        $right = $question->get_correct_response();
        $this->process_submission(['eq_l2' => '1', 'eq_r2' => '1'] + $right);
        $this->check_current_state(\question_state::$complete);
        $this->finish();
        $this->check_current_mark(1);
        $this->render();
        $this->assertStringContainsString('Not balanced: charge', $this->currentoutput);
        $this->assertStringContainsString('Start with the half reactions.', $this->currentoutput);
        $this->assertStringContainsString('5 Fe<sup>2+</sup>(aq)', $this->currentoutput);

        $classified = $question->classify_response($right)['_equation'];
        $this->assertSame('correct', $classified->responseclassid);
        $this->assertStringStartsWith('1 MnO4^-(aq) + 5 Fe^2+(aq) + 8 H^+ ->', $classified->response);
        $possible = \question_bank::get_qtype('unichem')->get_possible_responses(\question_bank::load_question_data($question->id));
        $this->assertSame(['_equation', 'n'], array_keys($possible));
        $this->assertArrayHasKey('multiple', $possible['_equation']);
    }

    public function test_lewis_structure(): void {
        $question = $this->make_question('lewis');
        $this->start_attempt_at_question($question, 'deferredfeedback', 4);
        $this->render();
        $this->assertStringContainsString('Bond order, O1–N2', $this->currentoutput);
        $this->assertStringContainsString('(not pairs)', $this->currentoutput);
        $this->process_submission(['lw_f1' => '0', 'lw_f4' => '0', 'lw_e' => '<i>'] + $question->get_correct_response());
        $this->check_current_state(\question_state::$invalid);
        $this->process_submission(['lw_f1' => '0', 'lw_f4' => '0'] + $question->get_correct_response());
        $this->check_current_state(\question_state::$complete);
        $this->finish();
        $this->check_current_mark(3.5);
        $this->render();
        $this->assertStringContainsString('Partly right', $this->currentoutput);
        $this->assertStringContainsString('O1: -1, N2: +1, O3: 0, O4: -1', $this->currentoutput);
    }

    public function test_drawing(): void {
        $question = $this->make_question('butanol');
        $this->start_attempt_at_question($question, 'deferredfeedback', 2);
        $this->render();
        $this->assertStringContainsString('(R)-butan-2-ol', $this->currentoutput);
        $this->assertStringContainsString('viewBox="0 0 600 400"', $this->currentoutput);
        $this->assertStringContainsString('Single bond', $this->currentoutput);
        $this->assertStringNotContainsString('C[C@', $this->currentoutput);
        $this->process_submission(['answer' => '{"atoms":[],"bonds":[]}']);
        $this->check_current_state(\question_state::$todo);
        $mirrored = str_replace('"dash"', '"wedge"', $question->get_correct_response()['answer'], $count);
        $this->assertSame(1, $count);
        $this->process_submission(['answer' => $mirrored]);
        $this->check_current_state(\question_state::$complete);
        $this->finish();
        $this->check_current_mark(1);
        $this->render();
        $this->assertStringContainsString('The mirror image of the right structure', $this->currentoutput);
        $this->assertStringContainsString('Look at the priorities.', $this->currentoutput);
        $this->assertStringContainsString('Structure with the formula C4H10O', $this->currentoutput);
        $this->assertStringContainsString('C<sub>4</sub>H<sub>10</sub>O', $this->currentoutput);
        $this->assertStringNotContainsString('Single bond', $this->currentoutput);
    }

    public function test_mechanism(): void {
        $question = $this->make_question('mechanism');
        $this->start_attempt_at_question($question, 'deferredfeedback', 2);
        $this->render();
        $this->assertStringContainsString('Step 1: Draw the arrows of the substitution', $this->currentoutput);
        $this->assertStringContainsString('Arrow for an electron pair', $this->currentoutput);
        foreach (['ELECTROPHILE', 'RETENTION', '&quot;to&quot;:&quot;a4', 'opposite'] as $key) {
            $this->assertStringNotContainsString($key, $this->currentoutput);
        }
        $right = $question->get_correct_response();
        $this->process_submission(['st_1' => $right['st_1']]);
        $this->check_current_state(\question_state::$invalid);
        $this->render();
        $this->assertStringContainsString('Step 2: Please draw a structure.', $this->currentoutput);
        // The product with retention gets half of the marks for its step.
        $mirrored = strtr($right['st_2'], ['"wedge"' => '"dash"', '"dash"' => '"wedge"']);
        $this->process_submission(['st_1' => $right['st_1'], 'st_2' => $mirrored]);
        $this->check_current_state(\question_state::$complete);
        $this->finish();
        $this->check_current_mark(1.5);
        $this->render();
        $this->assertStringContainsString('the configuration turns over', $this->currentoutput);
        $this->assertStringContainsString("C3\u{2013}Br4 \u{2192} Br4", $this->currentoutput);

        $classified = $question->classify_response(['st_2' => $mirrored])['_step2'];
        $this->assertSame('m_RETENTION', $classified->responseclassid);
        $possible = \question_bank::get_qtype('unichem')->get_possible_responses(\question_bank::load_question_data($question->id));
        $this->assertSame('Typical mistake: RETENTION', $possible['_step2']['m_RETENTION']->responseclass);
    }

    public function test_spectra(): void {
        $question = $this->make_question('spectra');
        $this->start_attempt_at_question($question, 'deferredfeedback', 4);
        $this->render();
        $this->assertStringContainsString('1H NMR (400 MHz, CDCl3)', $this->currentoutput);
        $this->assertStringContainsString('C<sub>4</sub>H<sub>8</sub>O<sub>2</sub>', $this->currentoutput);
        $this->assertStringContainsString('Atoms, 1H NMR, peak B at 2.04 ppm', $this->currentoutput);
        $this->assertStringContainsString('q, J = 7.1 Hz', $this->currentoutput);
        $this->assertStringNotContainsString('Typical of esters', $this->currentoutput);
        $right = $question->get_correct_response();
        $this->process_submission(['pk2_co' => 'C9'] + $right);
        $this->check_current_state(\question_state::$invalid);
        $this->process_submission(['pk2_co' => 'C4, O3'] + $right);
        $this->check_current_state(\question_state::$complete);
        $this->finish();
        $this->check_current_mark(3);
        $this->render();
        $this->assertStringContainsString('Not the right atoms', $this->currentoutput);
        $this->assertStringContainsString('Typical of esters.', $this->currentoutput);
        $this->assertStringContainsString('C4, O5', $this->currentoutput);
    }

    public function test_titration(): void {
        $question = $this->make_question('titration');
        $this->start_attempt_at_question($question, 'deferredfeedback', 2);
        $this->render();
        $this->assertStringContainsString('Half-equivalence point, volume', $this->currentoutput);
        $this->assertStringContainsString('Values of the curve', $this->currentoutput);
        $this->assertStringNotContainsString('4.76}', $this->currentoutput);
        $this->process_submission(['tt_half_v' => '12.5', 'tt_half_y' => '4.8', 'tt_eq_v' => '25', 'tt_eq_y' => '7']);
        $this->check_current_state(\question_state::$complete);
        $this->finish();
        $this->check_current_mark(1.5);
        $this->render();
        $this->assertStringContainsString('The volume is right, the other value is not', $this->currentoutput);
        $this->assertStringContainsString('25 mL, pH 8.73', $this->currentoutput);
        $this->assertStringContainsString('&quot;marks&quot;', $this->currentoutput);
    }

    public function test_complex(): void {
        $question = $this->make_question('complex');
        $this->start_attempt_at_question($question, 'deferredfeedback', 6);
        $this->render();
        foreach (['front left', 'NH₃', 'en (a)', 'Co<sup>3+</sup>', 't<sub>2g</sub>', 'd<sub>z²</sub>'] as $text) {
            $this->assertStringContainsString($text, $this->currentoutput);
        }
        foreach (['selected>', 'spin_state', '&quot;positions', 'point_group', 'low'] as $key) {
            $this->assertStringNotContainsString($key, $this->currentoutput);
        }
        $right = $question->get_correct_response();
        $this->process_submission(['cx_1' => ''] + $right);
        $this->check_current_state(\question_state::$invalid);
        // The cis isomer with its own point group, and a high-spin diagram with its own number of unpaired electrons.
        $cis = ['cx_1' => 'NH3', 'cx_3' => 'Cl^-', 'cx_group' => 'C2v'];
        $high = ['cf_xy' => 'ud', 'cf_xz' => 'u', 'cf_yz' => 'u', 'cf_z2' => 'u', 'cf_x2y2' => 'u', 'cf_unpaired' => '4'];
        $this->process_submission($cis + $high + $right);
        $this->check_current_state(\question_state::$complete);
        $this->finish();
        // Weights 2, 1, 2 and 1: half of the first, nothing of the third.
        $this->check_current_mark(3);
        $this->render();
        $this->assertStringContainsString('the stereochemistry differs', $this->currentoutput);
        $this->assertStringContainsString('Right for your own answer above', $this->currentoutput);
        $this->assertStringContainsString('The diagram of the other spin state', $this->currentoutput);
        $this->assertStringContainsString('top: Cl<sup>', $this->currentoutput);
        $this->assertStringContainsString('t2g: ↑↓ ↑↓ ↑↓; eg: – –', $this->currentoutput);
        $classified = $question->classify_response($cis + $high + $right);
        $possible = \question_bank::get_qtype('unichem')->get_possible_responses(\question_bank::load_question_data($question->id));
        foreach ($classified as $id => $response) {
            $this->assertArrayHasKey($response->responseclassid, $possible[$id]);
        }
    }

    public function test_kinetics(): void {
        $question = $this->make_question('kinetics');
        $this->start_attempt_at_question($question, 'deferredfeedback', 10);
        $this->render();
        $texts = [
            'Reaction coordinate', 'TS 1', 'Order in N₂O₅', 'ln [N₂O₅] against time', 'Rate constant (s<sup>-1</sup>)', 'with unit',
            'Change 3 → 1', 'monatomic ideal gas', 'Region IV', 'Phase at 298 K and 1 bar', 'Activation energy',
        ];
        foreach ($texts as $text) {
            $this->assertStringContainsString($text, $this->currentoutput);
        }
        foreach (['selected>', '145', 'constraints', '0.7726', '0.1338', '&quot;process'] as $key) {
            $this->assertStringNotContainsString($key, $this->currentoutput);
        }
        $right = $question->get_correct_response();
        $this->process_submission(['ep_p_ts1' => ''] + $right);
        $this->check_current_state(\question_state::$invalid);
        $wrong = ['ep_p_ts1' => '110', 'pd_region1' => 'gas', 'gp_process1' => 'adiabatic', 'rl_order1' => '2'] + $right;
        $this->process_submission($wrong);
        $this->check_current_state(\question_state::$complete);
        $this->finish();
        $this->check_current_state(\question_state::$gradedpartial);
        $this->render();
        $texts = ['Some of the energies are in the right order', 'Products &lt; Reactants', '&quot;legs', 'Supercritical fluid'];
        foreach ($texts as $text) {
            $this->assertStringContainsString($text, $this->currentoutput);
        }
        $possible = \question_bank::get_qtype('unichem')->get_possible_responses(\question_bank::load_question_data($question->id));
        foreach ($question->classify_response($wrong) as $id => $response) {
            $this->assertArrayHasKey($response->responseclassid, $possible[$id]);
        }
    }

    public function test_kinetics_right_answers(): void {
        foreach (['kinetics', 'profile', 'gas', 'rate'] as $name) {
            $question = $this->make_question($name);
            $this->start_attempt_at_question($question, 'deferredfeedback', 1);
            $this->process_submission($question->get_correct_response());
            $this->finish();
            $this->check_current_mark(1);
        }
    }

    public function test_regrade_needs_the_same_fields(): void {
        $question = $this->make_question('ice');
        $this->assertNull($question->validate_can_regrade_with_other_version($this->make_question('ice')));
        $this->assertNotNull($question->validate_can_regrade_with_other_version($this->make_question('energy')));
    }

    /**
     * Cases for {@see test_regrade_when_the_author_changed_the_task()}.
     *
     * @return array[] The task before and after, and whether the old answers still fit.
     */
    public static function get_changed_tasks(): array {
        $equation = static fn(string $reaction): array => [
            'mode' => 'stoichiometry',
            'equation' => ['reaction' => $reaction],
        ];
        $lewis = static fn(string $smiles): array => [
            'mode' => 'stoichiometry',
            'lewis' => ['structures' => [$smiles], 'ask' => ['structure' => 1, 'charges' => 1]],
        ];
        $spectrum = static fn(string $smiles, int $atom, float $position = 2.1): array => [
            'mode' => 'spectroscopy',
            'spectra' => [[
                'type' => '1H_NMR',
                'structure' => $smiles,
                'peaks' => [['peak_id' => 'methyl', 'position' => $position, 'integration' => 3, 'atoms' => [$atom]]],
            ]],
        ];
        return [
            'species in another order' => [$equation('H2 + O2 -> H2O'), $equation('O2 + H2 -> H2O'), false],
            'another species' => [$equation('H2 + O2 -> H2O'), $equation('N2 + O2 -> N2O'), true],
            'atoms in another order' => [$lewis('[O-][N+](=O)O'), $lewis('O[N+](=O)[O-]'), false],
            'another element' => [$lewis('O=C=O'), $lewis('S=C=O'), true],
            'numbers of the atoms' => [$spectrum('CC=O', 1), $spectrum('O=CC', 3), false],
            'position of a peak' => [$spectrum('CC=O', 1), $spectrum('CC=O', 1, 2.2), true],
        ];
    }

    /**
     * A regrade is refused if the fields ask about the same things in another order.
     *
     * @dataProvider get_changed_tasks
     * @param array $before Definition.
     * @param array $after Definition of the new version.
     * @param bool $fits Whether the old answers still fit.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('get_changed_tasks')]
    public function test_regrade_when_the_author_changed_the_task(array $before, array $after, bool $fits): void {
        $old = $this->make_question('ice', ['definition' => json_encode($before)]);
        $new = $this->make_question('ice', ['definition' => json_encode($after)]);
        $this->start_attempt_at_question($old, 'deferredfeedback', 4);
        $this->process_submission($old->get_correct_response());
        $this->finish();
        $this->check_current_mark(4);
        $error = $this->get_question_attempt()->validate_can_regrade_with_other_version($new);
        $this->assertSame($fits ? null : get_string('regradefieldsmoved', 'qtype_unichem'), $error);
    }

    /**
     * Cases for {@see test_regrade_when_the_author_changed_a_variant()}.
     *
     * @return array[] Substances before and after, and whether the old answers still fit.
     */
    public static function get_changed_variants(): array {
        $make = static fn(string $name, string $smiles, float $position, int $atom): array => [
            'name' => $name, 'smiles' => $smiles, 'p' => $position, 'at' => $atom,
        ];
        $first = $make('acetaldehyde', 'CC=O', 2.2, 1);
        $acid = $make('acetic acid', 'CC(=O)O', 2.1, 1);
        $third = $make('acetonitrile', 'CC#N', 2.0, 1);
        $before = [$first, $acid, $third];
        return [
            'one more substance' => [$before, [...$before, $make('chloromethane', 'CCl', 3.0, 1)], true],
            'another position' => [$before, [$first, ['p' => 2.15] + $acid, $third], true],
            'the second one drawn in another order' => [
                $before, [$first, $make('acetic acid', 'OC(=O)C', 2.1, 4), $third], false,
            ],
            'the last one drawn in another order' => [
                $before, [$first, $acid, $make('acetonitrile', 'N#CC', 2.0, 3)], false,
            ],
        ];
    }

    /**
     * With random variants, the values that the attempts have drawn decide whether the old answers still fit.
     *
     * @dataProvider get_changed_variants
     * @param array $before Substances.
     * @param array $after Substances of the new version.
     * @param bool $fits Whether the old answers still fit.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('get_changed_variants')]
    public function test_regrade_when_the_author_changed_a_variant(array $before, array $after, bool $fits): void {
        $definition = json_encode(['mode' => 'spectroscopy', 'spectra' => [[
            'type' => '1H_NMR',
            'structure' => '{{s.smiles}}',
            'peaks' => [['peak_id' => 'methyl', 'position' => '{{s.p}}', 'integration' => 3, 'atoms' => ['{{s.at}}']]],
        ]]]);
        [$old, $new] = array_map(fn(array $substances): \qtype_unichem_question => $this->make_question('ice', [
            'definition' => $definition,
            'procedural' => json_encode(['parameters' => ['s' => ['values' => $substances]]]),
        ]), [$before, $after]);
        for ($variant = 1; $variant <= 3; $variant++) {
            $this->start_attempt_at_question($old, 'deferredfeedback', 4, $variant);
            $this->process_submission($old->get_correct_response());
            $this->finish();
            $this->check_current_mark(4);
            $error = $this->get_question_attempt()->validate_can_regrade_with_other_version($new);
            $this->assertSame($fits ? null : get_string('regradefieldsmoved', 'qtype_unichem'), $error);
            $this->assertSame($error, $new->validate_can_regrade_with_other_version($old));
            if ($fits) {
                $drawn = $new->template->refresh($old->template->draw($variant));
                $task = $new->template->make($drawn)->make_mode($new->settings);
                $this->assertEquals(1, $task->grade($old->get_correct_response())->fraction());
            }
        }
    }

    public function test_random_variant(): void {
        $question = $this->make_question('variants');
        $this->assertSame(20, $question->get_num_variants());
        $this->start_attempt_at_question($question, 'interactive', 3, 4);
        $template = $question->template;
        $values = $template->get_values($template->draw(4));
        $params = $this->get_question_attempt()->get_step(0)->get_qt_var('_params');
        $this->assertEquals($template->draw(4), json_decode($params, true));
        $this->assertStringNotContainsString('expected', $params);
        $this->render();
        $this->assertStringNotContainsString('{{', $this->currentoutput);
        $this->assertStringContainsString(placeholder::format($values['c'], '3') . ' M', $this->currentoutput);
        $this->assertStringNotContainsString(placeholder::format($values['x'], '3'), $this->currentoutput);

        // The attempt is loaded again with the same values.
        $this->save_quba();
        $this->load_quba();
        $loaded = $this->quba->get_question($this->slot);
        $this->assertStringContainsString(placeholder::format($values['acid.ka'], '2'), $loaded->questiontext);
        $this->assertSame('The pH is ' . placeholder::format($values['ph'], '.2') . '.', $loaded->generalfeedback);
        $this->assertSame('Start with ' . placeholder::format($values['c']) . ' M.', $loaded->hints[0]->hint);
        $this->process_submission($loaded->get_correct_response() + ['-submit' => 1]);
        $this->check_current_state(\question_state::$gradedright);
        $this->check_current_mark(3);
    }

    public function test_corrected_key_of_a_variant_counts_after_regrading(): void {
        $old = $this->make_question('variants');
        $this->start_attempt_at_question($old, 'deferredfeedback', 8, 2);
        $this->process_submission($old->get_correct_response());
        $this->finish();
        $this->check_current_mark(8);

        $rules = json_decode($old->procedural, true);
        foreach ($rules['parameters']['acid']['values'] as &$acid) {
            $acid['ka'] *= 4;
        }
        unset($acid);
        $rules['conditions'] = [];
        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $data = \question_bank::load_question_data($old->id);
        $record = $generator->update_question($data, 'variants', ['procedural' => json_encode($rules)]);
        $new = \question_bank::load_question($record->id);
        $this->assertNotEquals($old->id, $new->id);
        $this->assertNull($this->get_question_attempt()->validate_can_regrade_with_other_version($new));
        $this->quba->regrade_question($this->slot, true, null, $new);
        $this->assertLessThan(8, $this->quba->get_question_mark($this->slot));
        $drawn = json_decode($this->get_question_attempt()->get_step(0)->get_qt_var('_params'), true);
        $before = $old->template->draw(2);
        $this->assertSame($before['acid']['formula'], $drawn['acid']['formula']);
        $this->assertEqualsWithDelta($before['acid']['ka'] * 4, $drawn['acid']['ka'], 1e-12);

        $this->assertNotNull($new->validate_can_regrade_with_other_version($this->make_question('ice')));
    }
}
