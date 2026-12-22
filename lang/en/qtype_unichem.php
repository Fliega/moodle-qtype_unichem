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

/**
 * English strings of the chemistry question type.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['atom'] = 'Atom';
$string['atomscaption'] = 'Electrons and charges of the atoms';
$string['balanceany'] = 'Balance the equation. Enter whole numbers or fractions such as 1/2, also when a coefficient is 1.';
$string['balancedequation'] = 'Balanced equation';
$string['balancesmallest'] = 'Balance the equation with the smallest whole numbers. Also enter a 1.';
$string['bond'] = 'Bond';
$string['bondorder'] = 'Bond order';
$string['bondscaption'] = 'Bonds';
$string['boundhydrogens'] = 'Bound hydrogen atoms';
$string['cascadegrading'] = 'Check answers against earlier ones';
$string['cascadegrading_help'] = 'If set to yes, formal charges are checked against the Lewis structure of the student, even if that structure is wrong. Otherwise they only count together with a right structure.';
$string['charge'] = 'charge';
$string['coefficientleft'] = 'Coefficient of {$a} on the left';
$string['coefficientright'] = 'Coefficient of {$a} on the right';
$string['definition'] = 'Task and key (JSON)';
$string['definition_help'] = 'The task with its right answers. New questions start with a working example. A task has one or more of <b>ice_table_cells</b>, <b>equation</b> and <b>lewis</b>.

Table and single results:

* <b>reaction_display</b>: equation shown above the task. Write charges with a caret, as in SO4^2-.
* <b>ice_table_cells</b>: cells of the table and single results. Each needs a <b>cell_id</b>, and either <b>row</b> and <b>column</b> or a <b>label</b>.
* <b>given</b>: text shown in the cell. Cells without it are filled in by students and need <b>expected</b>.
* <b>expected</b>: right value as text, for example "0.00211". Its digits must match <b>sigfigs</b>.
* <b>unit</b>: unit of the right value, for example "M", "kJ/mol" or "pH". Students can use any unit of the same kind.
* <b>unit_shown</b>: true prints the unit next to the field, so that a plain number is enough.
* <b>sigfigs</b>: significant figures; for pH and other logarithms, decimal places.
* <b>weight</b>: weight relative to the other cells, 1 if left out.
* <b>tolerance</b>: accepted difference in the unit of the right value. Replaces the tolerance in percent.
* <b>feedback</b>: shown when the answer is not fully right.

Equation to balance, for example {"reaction": "MnO4^- + Fe^2+ -> Mn^2+ + Fe^3+", "medium": "acidic"}:

* <b>reaction</b>: equation without coefficients. The right ones are calculated.
* <b>medium</b>: "acidic" lets students add H^+ and H2O, "basic" OH^- and H2O.
* <b>reduced</b>: false accepts multiples and fractions.

Lewis structure, for example {"structures": ["O=C=O"], "ask": {"structure": 2, "charges": 1}}:

* <b>structures</b>: right structures as SMILES. List other accepted resonance structures after the first one.
* <b>ask</b>: weights of what students fill in: "electrons", "structure" and "charges".
* <b>name</b>: formula shown to students.';
$string['enforcesigfigs'] = 'Check significant figures';
$string['enforcesigfigs_help'] = 'A right value with the wrong number of significant figures gets 80% of the marks for its cell. Only cells with "sigfigs" are checked.';
$string['errorcellexpected'] = 'Cell "{$a}": "expected" must be a number without a unit.';
$string['errorcellid'] = 'Cell "{$a}": "cell_id" must start with a letter and have up to 28 letters, digits and underscores.';
$string['errorcellkeys'] = 'Cell "{$a}" has a property that is not known. Check the spelling.';
$string['errorcelllabel'] = 'Cell "{$a}" needs a "label", or a "row" and a "column".';
$string['errorcellposition'] = 'Cell "{$a}" needs both "row" and "column", or neither.';
$string['errorcells'] = '"ice_table_cells" must be a list of 1 to {$a} cells.';
$string['errorcellsigfigs'] = 'Cell "{$a}": "sigfigs" must be from 1 to 15, and "expected" must be text in quotes with that many significant figures (decimal places for pH).';
$string['errorcelltext'] = 'Cell "{$a}": labels, units, given values and feedback must be text of up to 500 characters.';
$string['errorcelltolerance'] = 'Cell "{$a}": "tolerance" must be a number that is not negative.';
$string['errorcellunit'] = 'Cell "{$a}": the unit is not known.';
$string['errorcellunitshown'] = 'Cell "{$a}": "unit_shown" must be true or false.';
$string['errorcellvalue'] = 'Cell "{$a}" needs either "given" or "expected".';
$string['errorcellweight'] = 'Cell "{$a}": "weight" must be a number that is not negative.';
$string['errorduplicateid'] = 'Every cell needs its own "cell_id". Upper and lower case count as the same.';
$string['errorduplicateplace'] = 'Two cells have the same row and column.';
$string['errorequationambiguous'] = 'The equation can be balanced in more than one way. Split it into separate reactions.';
$string['errorequationarrow'] = '"reaction" must have two sides with an arrow between them: ->, => or <=>, with spaces around it, and up to 1000 characters.';
$string['errorequationcharge'] = 'The charge of "{$a}" is not clear. Write it with a caret, as in Fe^3+ or I3^-.';
$string['errorequationcoefficient'] = 'Leave out the coefficient in "{$a}". The right ones are calculated.';
$string['errorequationformula'] = 'The formula "{$a}" cannot be read. Put spaces around plus signs between formulas, and write charges as in SO4^2-.';
$string['errorequationimpossible'] = 'The equation cannot be balanced. Check the formulas, the charges and the "medium".';
$string['errorequationkeys'] = '"equation" can have these properties: {$a}.';
$string['errorequationmedium'] = '"medium" must be one of: {$a}.';
$string['errorequationtoocomplex'] = 'The equation is too complex to balance.';
$string['errorequationtoolarge'] = 'An equation can have up to {$a} formulas.';
$string['errorequationvalues'] = '"equation" needs a "reaction" as text. "reduced" must be true or false, "weight" a number that is not negative, and "feedback" text of up to 500 characters.';
$string['errorjson'] = 'The definition is not valid JSON: {$a}.';
$string['errorkeys'] = 'These properties are not known: {$a}.';
$string['errorlewisask'] = '"ask" must have a weight that is not negative for at least one of: {$a}.';
$string['errorlewiskeys'] = '"lewis" can have these properties: {$a}.';
$string['errorlewissize'] = 'A Lewis structure must be in one piece and have up to {$a} atoms without hydrogen.';
$string['errorlewisskeleton'] = '"{$a}" does not have the same atoms, connections and charge as the first structure.';
$string['errorlewissmiles'] = 'Structure "{$a->smiles}": {$a->error}';
$string['errorlewisstructures'] = '"structures" must be a list of 1 to {$a} SMILES.';
$string['errorlewistext'] = '"name" and "feedback" must be text of up to 500 characters.';
$string['errormode'] = '"mode" must be one of: {$a}.';
$string['errormoleculearomatic'] = 'The double bonds of an aromatic ring cannot be placed. Hydrogen atoms on nitrogen must be written, as in [nH].';
$string['errormoleculebond'] = 'Two atoms have more than one bond line between them, or an atom has a bond to itself.';
$string['errormoleculecomplex'] = 'The structure is too symmetrical and too large to compare.';
$string['errormoleculeelectrons'] = '{$a} has more bonds than it has electrons for.';
$string['errormoleculeelement'] = 'There is no element "{$a}".';
$string['errormoleculeempty'] = 'The structure is empty.';
$string['errormoleculemaingroup'] = 'Lewis structures need main group elements. {$a} is not one.';
$string['errormoleculemol'] = 'The MOL file cannot be read. Check line {$a}.';
$string['errormoleculering'] = 'The SMILES has a ring number that is used only once.';
$string['errormoleculestereo'] = 'The SMILES has stereochemistry that contradicts itself or is not supported.';
$string['errormoleculesyntax'] = 'The SMILES cannot be read. Check character {$a}.';
$string['errormoleculetoolarge'] = 'Structures can have up to {$a} atoms without hydrogen.';
$string['errormoleculetoolong'] = 'Structures can be up to {$a} characters long.';
$string['errormoleculeversion'] = 'MOL files of version V3000 cannot be read. Save the file as V2000.';
$string['errormoleculewedge'] = 'The wedged bonds at atom {$a} do not show a clear configuration.';
$string['errornoparts'] = 'The definition needs at least one of: {$a}.';
$string['errornoweight'] = 'At least one item must be filled in by students and have a weight above 0.';
$string['errorrange'] = 'Enter a number from 0 to {$a}.';
$string['errorreaction'] = '"reaction_display" and "subtype" must be text.';
$string['errortoolarge'] = 'The definition is too large.';
$string['fieldlabel'] = '{$a->field}, {$a->name}';
$string['formalcharge'] = 'Formal charge';
$string['gradingheader'] = 'Grading';
$string['lewischarges'] = 'Formal charges';
$string['lewiselectrons'] = 'Valence electrons in total';
$string['lewishelp'] = 'Enter the order of each bond, and for each atom the number of electrons (not pairs) that are not in bonds.';
$string['lewisstructure'] = 'Lewis structure';
$string['negativepenalty'] = 'Deduction for wrong answers';
$string['negativepenalty_help'] = 'Share of the marks of a cell or another item taken off when its answer is wrong, from 0 to 1. Empty fields cost nothing, and the question never gets less than 0.';
$string['nonbonding'] = 'Nonbonding electrons';
$string['numerictolerance'] = 'Tolerance (%)';
$string['numerictolerance_help'] = 'How far a value may be from the right one, in percent of the right value. Cells with their own "tolerance" ignore this.';
$string['optionalspecies'] = 'If needed, add on either side: {$a}. Leave the other fields empty.';
$string['outcome_blank'] = 'Not answered';
$string['outcome_correct'] = 'Correct';
$string['outcome_electrons'] = 'The number of electrons in the structure is not right';
$string['outcome_incorrect'] = 'Incorrect value';
$string['outcome_missingunit'] = 'The unit is missing';
$string['outcome_multiple'] = 'Balanced, but not with the smallest whole numbers';
$string['outcome_nostructure'] = 'Depends on the Lewis structure, which is missing or not right';
$string['outcome_partial'] = 'Partly right';
$string['outcome_possible'] = 'Follows the octet rule, but there is a better structure';
$string['outcome_shells'] = 'Some atoms have too few or too many electrons';
$string['outcome_sigfigs'] = 'Correct value, wrong number of significant figures';
$string['outcome_unbalanced'] = 'Not balanced';
$string['outcome_unreadable'] = 'Not a number';
$string['outcome_wrongunit'] = 'The unit does not fit';
$string['pleasecorrect'] = 'Enter a number, with a known unit if needed. Use a decimal point. Check: {$a}';
$string['pleasecorrectcoefficients'] = 'Enter coefficients as whole numbers, fractions such as 1/2 or decimals such as 0.5.';
$string['pleasecorrectlewis'] = 'Enter bond orders from 1 to 3, electrons as whole numbers, and charges such as +1, 0 or -1.';
$string['pleasefillall'] = 'Please fill in all fields.';
$string['pleasefillcoefficients'] = 'Please enter all coefficients, also when they are 1.';
$string['pluginname'] = 'Chemistry';
$string['pluginname_help'] = 'Students fill in ICE tables and calculated results, balance equations and work out Lewis structures. Units are converted, and significant figures can count.';
$string['pluginnameadding'] = 'Adding a chemistry question';
$string['pluginnameediting'] = 'Editing a chemistry question';
$string['pluginnamesummary'] = 'ICE tables, calculations with units and significant figures, balancing equations and Lewis structures.';
$string['privacy:preference:defaultmark'] = 'Default mark of the last new chemistry question.';
$string['privacy:preference:enforcesigfigs'] = 'Whether the last new chemistry question checked significant figures.';
$string['privacy:preference:negativepenalty'] = 'Deduction for wrong answers in the last new chemistry question.';
$string['privacy:preference:numerictolerance'] = 'Tolerance of the last new chemistry question.';
$string['privacy:preference:penalty'] = 'Penalty for each wrong try in the last new chemistry question.';
$string['privacy:preference:sigfigtolerance'] = 'Accepted difference in significant figures in the last new chemistry question.';
$string['regradefieldsdiffer'] = 'The versions have different answer fields.';
$string['rightanswers'] = 'The right answers are:';
$string['row_change'] = 'Change';
$string['row_equilibrium'] = 'Equilibrium';
$string['row_initial'] = 'Initial';
$string['settingenforcesigfigs_desc'] = 'Whether new questions check significant figures.';
$string['settingnumerictolerance_desc'] = 'Tolerance of new questions in percent.';
$string['sigfigtolerance'] = 'Accepted difference in significant figures';
$string['sigfigtolerance_help'] = 'With 1, an answer with one figure too many or too few still gets full marks.';
$string['tablecaption'] = 'Values to fill in';
$string['taskheader'] = 'Chemistry task';
$string['unbalancedin'] = 'Not balanced: {$a}';
$string['withunit'] = 'with unit';
