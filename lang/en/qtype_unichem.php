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

$string['achiral'] = 'Achiral';
$string['announcearrow'] = 'Curved arrow for {$a->type}, from {$a->from} to {$a->to}.';
$string['announcearrowstart'] = 'The arrow starts at {$a->from}. Go to the atom or bond it points to and use the same tool again.';
$string['announceatom'] = 'Atom {$a->number}: {$a->element}, hydrogen atoms: {$a->hydrogens}, charge: {$a->charge}, bound to: {$a->neighbours}.';
$string['announcebond'] = 'Bond from {$a->from} to {$a->to}: {$a->type}.';
$string['announceempty'] = 'The drawing area is empty.';
$string['announcejoin'] = 'Go to another atom and press J to connect it with atom {$a->number}.';
$string['announceremoved'] = 'Removed.';
$string['announcetoolarge'] = 'A structure can have up to {$a->max} atoms.';
$string['announcetoomany'] = 'This atom has too many bonds.';
$string['announcetoomanyarrows'] = 'A drawing can have up to {$a->max} curved arrows.';
$string['arrhenius_constant'] = 'Rate constant at {$a}';
$string['arrhenius_energy'] = 'Activation energy';
$string['arrhenius_intercept'] = 'Intercept, ln A';
$string['arrhenius_slope'] = 'Slope of ln k against 1/T';
$string['arrheniusplot'] = 'Logarithm of the rate constant against the inverse temperature. The values are in the table above.';
$string['arrowarea'] = 'Drawing area for curved arrows';
$string['arrowfull'] = 'an electron pair';
$string['arrowhalf'] = 'a single electron';
$string['arrowhelp'] = 'Drag from the electrons to where they go, or click both one after the other. An arrow from an atom takes its lone pair or single electron, an arrow from a bond the electrons of the bond.';
$string['assigncarbon'] = 'Enter the carbon atoms that cause each signal, for example C3. Of equivalent atoms, one is enough. You can also choose a signal and then click atoms in the structure, or go to them with the arrow keys and press Enter.';
$string['assigninfrared'] = 'Enter both atoms of the bond that causes each band, for example C3, O4. You can also choose a band and then click the bond in the structure, or go to it with the arrow keys and press Enter.';
$string['assignmass'] = 'Enter all atoms of the fragment that causes each peak, for example C1, C2. You can also choose a peak and then click atoms in the structure, or go to them with the arrow keys and press Enter.';
$string['assignproton'] = 'Enter the atoms whose hydrogen atoms cause each signal, for example C3. Of equivalent atoms, one is enough. You can also choose a signal and then click atoms in the structure, or go to them with the arrow keys and press Enter.';
$string['assignspectra'] = 'Let students assign a spectrum';
$string['atom'] = 'Atom';
$string['atoms'] = 'Atoms';
$string['atomscaption'] = 'Electrons and charges of the atoms';
$string['atomsof'] = 'Atoms, {$a}';
$string['balanceany'] = 'Balance the equation. Enter whole numbers or fractions such as 1/2, also when a coefficient is 1.';
$string['balancedequation'] = 'Balanced equation';
$string['balancesmallest'] = 'Balance the equation with the smallest whole numbers. Also enter a 1.';
$string['bond'] = 'Bond';
$string['bonddash'] = 'Dashed bond, away from the viewer';
$string['bonddouble'] = 'Double bond';
$string['bondeither'] = 'Double bond with open geometry';
$string['bondname'] = 'bond {$a->from}–{$a->to}';
$string['bondorder'] = 'Bond order';
$string['bondscaption'] = 'Bonds';
$string['bondsingle'] = 'Single bond';
$string['bondtriple'] = 'Triple bond';
$string['bondwedge'] = 'Wedged bond, towards the viewer';
$string['boundhydrogens'] = 'Bound hydrogen atoms';
$string['buildcomplexes'] = 'Let students build a complex';
$string['cachedef_mistakes'] = 'Typical mistakes in quizzes';
$string['canvasheight'] = 'Height of the drawing area';
$string['canvaswidth'] = 'Width of the drawing area';
$string['cascadegrading'] = 'Check answers against earlier ones';
$string['cascadegrading_help'] = 'If set to yes, formal charges are checked against the Lewis structure of the student, even if that structure is wrong. Otherwise they only count together with a right structure. In a synthesis, a step with "transform" is checked against what the reaction makes of the student\'s own structure in the step before. In diagrams, complexes, energy profiles, rate laws and changes of a gas, answers that fit the student\'s own wrong answers above them get full marks.';
$string['changelabel'] = 'Change {$a->from} → {$a->to}';
$string['charge'] = 'charge';
$string['chiral'] = 'Chiral';
$string['choose'] = 'Choose...';
$string['coefficientleft'] = 'Coefficient of {$a} on the left';
$string['coefficientright'] = 'Coefficient of {$a} on the right';
$string['complex_chirality'] = 'Chirality';
$string['complex_isomer'] = 'Isomer';
$string['complex_isomers'] = 'Number of stereoisomers (mirror images count as two)';
$string['complex_point_group'] = 'Point group (ligands count as points)';
$string['complex_structure'] = 'Complex';
$string['complexhelp'] = 'Choose a ligand for each position. You can also choose a ligand here and then click positions in the picture. Positions of the same chelate have the same letter.';
$string['complexneedsjavascript'] = 'The picture needs JavaScript. The complex can also be entered with the fields.';
$string['complexpicture'] = 'Picture of the complex. The ligands are listed as text next to it.';
$string['curvevalues'] = 'Values of the curve';
$string['datacaption'] = 'Values for this task';
$string['definition'] = 'Task and key (JSON)';
$string['definition_help'] = 'The task with its right answers. New questions start with a working example. With the mode "stoichiometry", a task has one or more of <b>ice_table_cells</b>, <b>equation</b> and <b>lewis</b>. With the mode "structure", it has a <b>drawing</b>, with the mode "mechanism" a list of <b>steps</b>. With the mode "spectroscopy", it has one or more of <b>spectra</b>, <b>titration</b>, <b>ice_table_cells</b> and <b>drawing</b>. With the mode "inorganic", it has one or more of <b>complex</b>, <b>crystal_field</b> and <b>ice_table_cells</b>. With the mode "kinetics", it has one or more of <b>profile</b>, <b>rate_law</b>, <b>arrhenius</b>, <b>gas_path</b>, <b>phase_diagram</b> and <b>ice_table_cells</b>.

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
* <b>name</b>: formula shown to students.

Structure to draw, for example {"mode": "structure", "drawing": {"structures": ["C[C@@H](O)CC"]}}:

* <b>structures</b>: right structures as SMILES or as drawings. The first one is the key; the drawing area above changes it.
* <b>initial_canvas</b>: drawing that students start with.
* <b>name</b>: text above the drawing area.
* <b>resonance</b>: true accepts all resonance structures of the right ones.
* <b>misconceptions</b>: typical mistakes, each with a <b>code</b> for the statistics, a <b>structure</b> and a <b>feedback</b>.

Steps of a mechanism or a synthesis. They can have the same properties as a drawing, and:

* <b>task</b>: "arrows" for curved arrows on a given structure, "structure" for a structure, "both" for a structure with arrows. Draw right structures and mistakes with their arrows in the drawing area above.
* <b>reagents</b>: text above the drawing area.
* <b>transform</b>: reaction that leads from the step before to this one, for example "pcc" or "nabh4". It is used to carry errors forward.

Spectra, for example {"type": "IR", "structure": "CC(=O)C", "peaks": [{"peak_id": "co", "position": 1715, "atoms": [2, 3]}]}:

* <b>type</b>: "1H_NMR", "13C_NMR", "IR" or "MS". Import a JCAMP-DX file above to add a measured spectrum with its peaks.
* <b>structure</b>: SMILES or drawing that is shown with numbered atoms. Leave it out if students have to find it.
* <b>peaks</b>: each needs a <b>peak_id</b> and a <b>position</b>. Students assign the peaks that have <b>atoms</b>, the numbers of the right atoms.
* <b>multiplicity</b>, <b>j_hz</b>, <b>integration</b>: for proton signals. <b>intensity</b>: height of other peaks in percent.

Titration curve, see the button for an example:

* <b>analyte</b>, <b>titrant</b>: concentrations, volume, and values of pKa or potentials. The curve is calculated.
* <b>points</b>: points that students find, <b>at</b> "start", "half_equivalence" or "equivalence", or at a <b>volume_ml</b>.
* <b>show_curve</b>: false shows only the axes, so that students work out the points.

Kinetics and thermodynamics, with the mode "kinetics". See the buttons for examples:

* <b>profile</b>: energy profile with <b>points</b>, each with an <b>energy</b>. <b>transition</b> marks transition states, <b>locked</b> points are given. <b>constraints</b> such as "ts1 > ts2" check the order.
* <b>rate_law</b>: <b>experiments</b> with initial rates, or a <b>series</b> of concentrations. Orders and rate constant are calculated from the values.
* <b>arrhenius</b>: <b>temperatures</b> and <b>constants</b>. The activation energy is calculated.
* <b>gas_path</b>: <b>steps</b> of an ideal gas from a <b>start</b>. States, work and heat are calculated.
* <b>phase_diagram</b>: <b>triple</b> point, <b>critical</b> point, <b>melting_slope</b> and <b>sublimation_heat</b>. The lines are calculated.';
$string['diagramshown'] = 'Diagram';
$string['draftrestored'] = 'Your last changes had not reached the server. They have been restored.';
$string['drawingarea'] = 'Drawing area for a structure';
$string['drawingheader'] = 'Drawing';
$string['drawinghelp'] = 'Choose a tool, then click in the drawing area. Drag from an atom to draw a bond in a direction. Hydrogen atoms on carbon are left out, those on other atoms are added.';
$string['drawingplaceholder'] = 'This structure is a placeholder that differs between variants. If you draw here, the drawing replaces it.';
$string['drawmechanisms'] = 'Let students draw a mechanism';
$string['drawnhere'] = 'Draw';
$string['drawprofiles'] = 'Let students draw an energy profile';
$string['drawstructures'] = 'Let students draw a structure';
$string['emptyorbital'] = 'empty';
$string['energy'] = 'Energy';
$string['enforcesigfigs'] = 'Check significant figures';
$string['enforcesigfigs_help'] = 'A right value with the wrong number of significant figures gets 80% of the marks for its cell. Only cells with "sigfigs" are checked.';
$string['enforcestereo'] = 'Check stereochemistry';
$string['enforcestereo_help'] = 'If set to yes, wedges and the geometry of double bonds must match. A structure with the right bonds but other stereochemistry gets 50%. Double bonds that the right structure leaves open can have any geometry. The mirror image of a complex gets 50% too, or full marks if set to no.';
$string['errorarrhenius'] = '"arrhenius": {$a}';
$string['errorarrheniusat'] = 'To ask for the rate constant, "at" must be a temperature.';
$string['errorarrheniusdata'] = '"temperatures" and "constants" must be lists of the same length with 2 to {$a} numbers. All temperatures must be different and above absolute zero, all constants positive.';
$string['errorarrheniusslope'] = 'The constants must rise with the temperature.';
$string['errorarrheniusunits'] = '"temperature_unit" must be "K" or "°C", "constant_unit" a known unit such as "s^-1", and "show_plot" true or false.';
$string['errorarrowsmissing'] = 'Right structure {$a} has no arrows. Draw them, or change "task".';
$string['errorarrowsnoelectrons'] = 'Right structure {$a}: an arrow starts at an atom without electrons to give.';
$string['errorarrowsoctet'] = 'Right structure {$a}: the arrows give an atom too many electrons.';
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
$string['errorcomplex'] = '"complex": {$a}';
$string['errorcomplexchelate'] = 'A chelate in "positions" must be bound with all its donor atoms, and connected donor atoms cannot be on opposite sides.';
$string['errorcomplexgeometry'] = '"geometry" must be one of: {$a}. "choose_geometry" must be true or false.';
$string['errorcomplexisomer'] = 'The isomer can only be asked for if the ligands have two kinds of donor atoms: two and four or three and three in an octahedral complex, two and two in a square planar one. It must not have chelates with three donor atoms.';
$string['errorcomplexligands'] = '"ligands" must be a list of 1 to {$a} different ligands without spaces in their names. A chelate is written as {"name": "en", "donors": ["N", "N"]} with two or three donor atoms.';
$string['errorcomplexmetal'] = '"metal" must be the symbol of an element.';
$string['errorcomplexpositions'] = '"positions" must have one of these ligands: {$a->ligands} for each of these positions: {$a->sites}.';
$string['errorconstraint'] = 'The condition "{$a}" cannot be read. Compare points or sums of points and numbers, as in ts1 > ts2 or ts1 - reactants > 40.';
$string['errorconstraintkey'] = 'The energies of the points do not meet the condition "{$a}".';
$string['errorconstraints'] = '"constraints" must be a list of up to {$a} conditions.';
$string['errordrawinginitial'] = '"initial_canvas": {$a}';
$string['errordrawingkeys'] = '"drawing" can have these properties: {$a}.';
$string['errordrawingstructure'] = 'Right structure {$a->number}: {$a->error}';
$string['errordrawingstructures'] = '"structures" must be a list of 1 to {$a} structures, each as SMILES or as a drawing.';
$string['errordrawingvalence'] = 'An atom of {$a} has too many bonds.';
$string['errordrawingvalues'] = '"name" and "feedback" must be text of up to 500 characters, "weight" a number that is not negative, and "resonance" true or false.';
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
$string['errorfield'] = '"crystal_field": {$a}';
$string['errorfieldempty'] = 'An ion without d electrons has no diagram to fill.';
$string['errorfieldenergy'] = 'The stabilisation energy can only be asked for in octahedral and tetrahedral complexes.';
$string['errorfieldgeometry'] = '"geometry" must be one of: {$a}.';
$string['errorfieldmetal'] = '"metal" must be the symbol of a transition metal and "oxidation_state" a whole number that leaves 0 to 10 d electrons.';
$string['errorfieldnospin'] = 'High and low spin are the same with {$a} d electrons in this geometry, so the spin state cannot be asked for.';
$string['errorfieldspin'] = '"spin_state" must be "high" or "low". It can only be left out if both are the same.';
$string['errorgas'] = '"gas_path": {$a}';
$string['errorgasaxes'] = 'A state lies outside of the diagram. Check the values of the steps and "axes".';
$string['errorgasclosed'] = 'The last step does not lead back to the start. Check its "process" and the values of the steps before.';
$string['errorgasefficiency'] = 'The efficiency can only be asked for if the path is a cycle that does work.';
$string['errorgaskind'] = '"gas" must be one of: {$a}.';
$string['errorgassame'] = 'Every step must change the state of the gas.';
$string['errorgasstart'] = '"start" and "axes" need "volume_l" and "pressure_bar" with positive numbers.';
$string['errorgasstep'] = 'Step {$a->number} needs a "process" ({$a->processes}) and one value: "volume_l" or "pressure_bar", whichever changes, or in the last step "to_start": true. "label" must be text.';
$string['errorgassteps'] = '"steps" must be a list of 1 to {$a} steps.';
$string['errorjcampdata'] = 'The spectrum cannot be read. The table with its data is missing, damaged or of a form that is not supported.';
$string['errorjcampfrequency'] = 'The spectrum is given in Hz, but the file does not name the frequency of the spectrometer.';
$string['errorjcamptoolarge'] = 'The file is too large.';
$string['errorjcamptype'] = 'Only processed infrared, mass, 1H and 13C NMR spectra can be read. This file holds: {$a}';
$string['errorjson'] = 'The definition is not valid JSON: {$a}.';
$string['errorkeys'] = 'These properties are not known: {$a}.';
$string['errorlewisask'] = '"ask" must have a weight that is not negative for at least one of: {$a}.';
$string['errorlewiskeys'] = '"lewis" can have these properties: {$a}.';
$string['errorlewissize'] = 'A Lewis structure must be in one piece and have up to {$a} atoms without hydrogen.';
$string['errorlewisskeleton'] = '"{$a}" does not have the same atoms, connections and charge as the first structure.';
$string['errorlewissmiles'] = 'Structure "{$a->smiles}": {$a->error}';
$string['errorlewisstructures'] = '"structures" must be a list of 1 to {$a} SMILES.';
$string['errorlewistext'] = '"name" and "feedback" must be text of up to 500 characters.';
$string['errormisconception'] = 'Typical mistake "{$a->code}": {$a->error}';
$string['errormisconceptions'] = '"misconceptions" must be a list of up to {$a} mistakes. Each needs a "structure" and its own "code" of letters, digits and underscores, and can have a "feedback".';
$string['errormode'] = '"mode" must be one of: {$a}.';
$string['errormoleculearomatic'] = 'The double bonds of an aromatic ring cannot be placed. Hydrogen atoms on nitrogen must be written, as in [nH].';
$string['errormoleculearrows'] = 'A drawing can have up to {$a} curved arrows.';
$string['errormoleculebond'] = 'Two atoms have more than one bond line between them, or an atom has a bond to itself.';
$string['errormoleculecomplex'] = 'The structure is too symmetrical and too large to compare.';
$string['errormoleculedrawing'] = 'The drawing cannot be read.';
$string['errormoleculeelectrons'] = '{$a} has more bonds than it has electrons for.';
$string['errormoleculeelement'] = 'There is no element "{$a}".';
$string['errormoleculeempty'] = 'The structure is empty.';
$string['errormoleculelayout'] = 'No drawing with the right stereochemistry was found for this structure. Draw it, or import a MOL file.';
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
$string['errorpeakatoms'] = 'Peak "{$a}": "atoms" must be a list of numbers of atoms in the "structure" of the spectrum. Atoms for proton signals need hydrogen, those for carbon signals must be carbon.';
$string['errorpeakduplicate'] = 'Every peak of a spectrum needs its own "peak_id". Upper and lower case count as the same.';
$string['errorpeakid'] = 'Peak "{$a}": "peak_id" must start with a letter and have up to 20 letters, digits and underscores.';
$string['errorpeakkeys'] = 'Peak "{$a}" has a property that is not known. Check the spelling.';
$string['errorpeakposition'] = 'Peak "{$a}": "position" must be a number that is possible in this kind of spectrum.';
$string['errorpeaks'] = '"peaks" must be a list of up to {$a} peaks. Without a "trace", at least one is needed.';
$string['errorpeaksplitting'] = 'Peak "{$a}": only proton signals can have "multiplicity", "j_hz" and "integration". The multiplicity must be known, such as "t", "dd" or "br s", with one coupling constant for each of its letters.';
$string['errorpeakvalues'] = 'Peak "{$a}": "intensity" must be a number from 0 to 100, "integration" from 0 to 1000, "weight" a number that is not negative, and "feedback" text of up to 500 characters.';
$string['errorphase'] = '"phase_diagram": {$a}';
$string['errorphaseask'] = 'Points need "points" in "ask", and the other way round.';
$string['errorphaseaxes'] = '"axes" needs "temperature_k" and "pressure_bar", each with the lowest and the highest value, so that both the triple point and the critical point lie inside.';
$string['errorphaseboiling'] = '"boiling_point" must be the temperature in K at which the liquid boils at 1.01325 bar, between the triple point and the critical point.';
$string['errorphaseends'] = '"triple" and "critical" need "temperature_k" and "pressure_bar" with positive numbers. Both must be higher at the critical point.';
$string['errorphasepoint'] = 'Point "{$a}" needs its own "point_id" of letters, digits and underscores, and a "temperature_k" and "pressure_bar" in the diagram that are not close to a line. It can have "label", "weight" and "feedback".';
$string['errorphasepoints'] = '"points" must be a list of up to {$a} points.';
$string['errorphasetransition'] = '"transition_pressure" must be in the diagram and not above the critical pressure.';
$string['errorphasevalues'] = '"melting_slope" must be a number in bar/K that is at least 1 or at most -1, and "sublimation_heat" a positive number in kJ/mol.';
$string['errorpointduplicate'] = 'Every point needs its own "point_id". Upper and lower case count as the same.';
$string['errorpointid'] = 'Point "{$a}": "point_id" must start with a letter and have up to 20 letters, digits and underscores.';
$string['errorpointplace'] = 'Point "{$a}" needs either "volume_ml", or "at" with "start", "half_equivalence" or "equivalence". "number" must be a whole number that is not larger than the number of equivalence points.';
$string['errorpointrange'] = 'Point "{$a}" is not on the curve. Check "max_volume_ml"; a redox titration has no value before titrant is added.';
$string['errorpoints'] = '"points" must be a list of 1 to {$a} points.';
$string['errorpointvalues'] = 'Point "{$a}" has a property that is not known, or "label", "feedback" or "weight" is not valid.';
$string['errorprofile'] = '"profile": {$a}';
$string['errorprofilehighest'] = 'To ask for a barrier or the rate-determining step, one transition state must be higher than all others.';
$string['errorprofilelocked'] = 'At least one point must not be "locked", so that students have something to place.';
$string['errorprofileorder'] = 'To ask for the order of the energies, "constraints" are needed.';
$string['errorprofilepoint'] = 'Point "{$a}" needs its own "point_id" of up to 20 letters, digits and underscores, and an "energy". "transition" and "locked" must be true or false, "label" and "feedback" text, "tolerance" and "weight" numbers that are not negative.';
$string['errorprofilepoints'] = '"points" must be a list of 2 to {$a} points.';
$string['errorprofilequantity'] = '"quantity" must be one of: {$a}.';
$string['errorprofilerange'] = '"range" must have the lowest and the highest energy of the axis, with all points between them.';
$string['errorprofiletransition'] = 'A profile starts and ends with a state, and there must be a state between two transition states.';
$string['errorprofileunit'] = '"unit" must be a unit of energy per amount, such as "kJ/mol".';
$string['errorrange'] = 'Enter a number from 0 to {$a}.';
$string['errorrate'] = '"rate_law": {$a}';
$string['errorrateconstant'] = 'The rate constant can only be asked for if the orders add up to a whole number.';
$string['errorrateexperiments'] = '"experiments" must be a list of up to {$a} experiments, more than there are reactants. Each needs "concentrations", one for each reactant, and a "rate", all positive.';
$string['errorratekind'] = 'It needs either "experiments" or "series".';
$string['errorrateorders'] = 'The values do not show clear orders. Experiments must change each concentration on its own, and a series must cover more than one half-life.';
$string['errorratereactants'] = '"reactants" must be a list of 1 to {$a} names.';
$string['errorrateseries'] = '"series" needs one reactant, rising "times" and positive "concentrations", both with the same length of 4 to {$a} numbers.';
$string['errorrateseriesonly'] = 'The plot and the half-life can only be asked for with a "series".';
$string['errorrateunits'] = '"concentration_unit" and "time_unit" must be known units, such as "M" and "s".';
$string['errorreaction'] = '"reaction_display" and "subtype" must be text.';
$string['errorsize'] = 'Enter a whole number from {$a->min} to {$a->max}.';
$string['errorspectra'] = '"spectra" must be a list of 1 to {$a} spectra.';
$string['errorspectrum'] = 'Spectrum {$a->number}: {$a->error}';
$string['errorspectrumkeys'] = 'A spectrum can have these properties: {$a}.';
$string['errorspectrumreveals'] = 'Spectrum {$a} shows the structure that students have to draw. Leave out its "structure".';
$string['errorspectrumtrace'] = '"trace" is not valid. Import the spectrum again.';
$string['errorspectrumtype'] = '"type" must be one of: {$a}.';
$string['errorspectrumvalues'] = '"name", "solvent" and "molecular_formula" must be text of up to 500 characters, and "frequency_mhz" a number from 1 to 2000.';
$string['errorstepinitial'] = 'A step with the task "arrows" shows its right structure without the arrows, so it cannot have an "initial_canvas".';
$string['errorstepkeys'] = 'A step can have these properties: {$a}.';
$string['errorsteps'] = '"steps" must be a list of 1 to {$a} steps.';
$string['errorsteptransform'] = '"transform" must be one of: {$a}.';
$string['errorsteptransformplace'] = '"transform" needs a step with a structure to draw, right after another one.';
$string['errorsteptransformproduct'] = 'The reaction "{$a}" does not turn the right structure of the step before into this one. Check both, or leave out "transform".';
$string['errorstepvalues'] = '"name", "reagents" and "feedback" must be text of up to 500 characters, "weight" a number that is not negative, "resonance" true or false, and "task" one of: {$a}.';
$string['errortitration'] = '"titration": {$a}';
$string['errortitrationacidbase'] = '"analyte" needs "kind" ("acid" or "base"), "concentration" in mol/L and "volume_ml", and can have "pka", a rising list of up to 4 numbers. "titrant" needs only "concentration".';
$string['errortitrationkeys'] = 'It can have these properties: {$a}.';
$string['errortitrationredox'] = '"analyte" and "titrant" need "e0" in V, "electrons" and "concentration" in mol/L, the analyte also "volume_ml". Both potentials must differ by at least 0.05 V.';
$string['errortitrationtype'] = '"type" must be "acid_base" or "redox".';
$string['errortitrationvalues'] = '"max_volume_ml" must be a positive number, "show_curve" true or false, "name" text of up to 500 characters, and "tolerance" can have "volume_ml" and "value" with numbers that are not negative.';
$string['errortolerance'] = '"tolerance" must be a number that is not negative.';
$string['errortoolarge'] = 'The definition is too large.';
$string['errorvariant'] = 'Variant {$a->number} ({$a->values}): {$a->error}';
$string['errorvariantcondition'] = 'The condition "{$a}" cannot be read. Compare two calculations with <, >, <=, >=, = or !=.';
$string['errorvariantentries'] = '"{$a->name}" can have up to {$a->max} entries.';
$string['errorvariantexpression'] = 'The calculation "{$a}" cannot be read. Use numbers, names, + - * / ^, brackets and the functions sqrt, exp, ln, log, abs, round, min and max.';
$string['errorvariantfields'] = 'It has other answer fields than the first variant. All variants need the same ones.';
$string['errorvariantjson'] = 'The rules are not valid JSON: {$a}.';
$string['errorvariantkeys'] = 'The rules have properties that are not known: {$a}.';
$string['errorvariantname'] = '"{$a}" cannot be used as a name. Names start with a letter, have up to 30 letters, digits and underscores, and are used only once.';
$string['errorvariantnone'] = 'No combination of the values can be calculated and meets all conditions.';
$string['errorvariantnonumber'] = '"{$a}" is not a number, so it cannot be used in a calculation.';
$string['errorvariantnoparameters'] = 'The rules need at least one entry in "parameters".';
$string['errorvariantnoproduct'] = 'The reaction "{$a->reaction}" does not change the structure "{$a->smiles}".';
$string['errorvariantnotext'] = '"{$a}" is not a structure, so it cannot react.';
$string['errorvariantnumber'] = '"variants" must be a whole number from 1 to {$a}.';
$string['errorvariantparameter'] = 'Parameter "{$a}" needs either "min", "max" and "step" with up to 10,000 values, or "values" with a list of up to 100 numbers, texts or sets. All sets of a list need the same properties.';
$string['errorvariantreaction'] = '"{$a->name}" needs a "reaction" and, as "of", the name of a structure. The reactions are: {$a->reactions}.';
$string['errorvariantstructure'] = 'Structure "{$a->smiles}": {$a->error}';
$string['errorvarianttoolarge'] = 'The rules are too large.';
$string['errorvariantunknown'] = 'There is no value with the name "{$a}". A property of a set is written as name.property.';
$string['eventmistakesviewed'] = 'Typical mistakes viewed';
$string['eventreplayviewed'] = 'Recorded steps viewed';
$string['field_cfse'] = 'Stabilisation energy without pairing energy';
$string['field_diagram'] = 'Crystal field diagram';
$string['field_moment'] = 'Magnetic moment from the spin alone';
$string['field_spin'] = 'Spin state';
$string['field_unpaired'] = 'Unpaired electrons';
$string['fieldhelp'] = 'Fill the d orbitals with electrons. Leave empty orbitals as they are.';
$string['fieldlabel'] = '{$a->field}, {$a->name}';
$string['findratelaws'] = 'Let students find a rate law';
$string['followgases'] = 'Let students follow a gas through a cycle';
$string['formalcharge'] = 'Formal charge';
$string['gas_diatomic'] = 'diatomic ideal gas, reversible changes';
$string['gas_efficiency'] = 'Efficiency (work done divided by heat taken up)';
$string['gas_energy'] = 'Change of the internal energy on the whole path';
$string['gas_heat'] = 'Heat that the gas takes up on the whole path (negative if it gives off more)';
$string['gas_monatomic'] = 'monatomic ideal gas, reversible changes';
$string['gas_work'] = 'Work that the gas does on the whole path (negative if work is done on it)';
$string['gasaxes'] = 'Empty diagram of pressure against volume for the states of the gas';
$string['gashelp'] = 'Enter volume and pressure of each state. You can also choose a state in the table and then click in the diagram.';
$string['gasplot'] = 'Diagram of pressure against volume. The states are in the table.';
$string['geometry'] = 'Geometry';
$string['geometry_linear'] = 'linear';
$string['geometry_octahedral'] = 'octahedral';
$string['geometry_square_planar'] = 'square planar';
$string['geometry_square_pyramidal'] = 'square pyramidal';
$string['geometry_tetrahedral'] = 'tetrahedral';
$string['geometry_trigonal_bipyramidal'] = 'trigonal bipyramidal';
$string['geometry_trigonal_planar'] = 'trigonal planar';
$string['gradingheader'] = 'Grading';
$string['highspin'] = 'High spin';
$string['import'] = 'Import';
$string['importfile'] = 'or open a file:';
$string['importstructure'] = 'SMILES, or contents of a MOL file (V2000) or a JCAMP-DX file with a spectrum';
$string['initialrate'] = 'Initial rate';
$string['integration'] = 'Integral';
$string['keyapart'] = 'Add an atom that is not bound to the others.';
$string['keyarrows'] = 'Go to the next atom or bond in this direction.';
$string['keyarrowtools'] = 'Start a curved arrow at the atom or bond, and press it again where the arrow ends. M moves an electron pair, K a single electron (half a head).';
$string['keyatoms'] = 'Change the element of the atom. L is chlorine, R is bromine.';
$string['keyboard'] = 'Keyboard';
$string['keybonds'] = 'At an atom: add a carbon atom with a single, double, triple, wedged or dashed bond. At a bond: change it. The same wedge again turns it around.';
$string['keycharge'] = 'Change the charge.';
$string['keyerase'] = 'Remove the atom or bond.';
$string['keyjoin'] = 'Connect two atoms: press it at both.';
$string['keynudge'] = 'Move the atom or bond.';
$string['keyrings'] = 'Add a benzene ring, or a ring of six or five atoms.';
$string['keyundo'] = 'Undo and redo.';
$string['lewischarges'] = 'Formal charges';
$string['lewiselectrons'] = 'Valence electrons in total';
$string['lewishelp'] = 'Enter the order of each bond, and for each atom the number of electrons (not pairs) that are not in bonds.';
$string['lewisstructure'] = 'Lewis structure';
$string['ligands'] = 'Ligands';
$string['line'] = 'Line';
$string['linenumber'] = 'Line {$a}';
$string['lowspin'] = 'Low spin';
$string['misconception'] = 'Typical mistake: {$a}';
$string['mistakesanswered'] = 'Students who answered';
$string['mistakescode'] = 'Code';
$string['mistakescount'] = 'Students with this mistake';
$string['mistakesdownload'] = 'Download the table as';
$string['mistakesintro'] = 'Each student counts once for each mistake, however many attempts there are. Mistakes with a code were named by the author of the question.';
$string['mistakesnone'] = 'There are no mistakes in finished attempts.';
$string['mistakespart'] = 'Part';
$string['mistakesquestion'] = 'Question';
$string['mistakesrefresh'] = 'Count again';
$string['mistakesreport'] = 'Typical mistakes in chemistry questions';
$string['mistakesshare'] = 'Share';
$string['mistakesstudents'] = 'Students with finished attempts: {$a->students}. Counted on {$a->time}.';
$string['mistakestext'] = 'Mistake';
$string['molecularformula'] = 'Molecular formula:';
$string['morevariants'] = 'Show the next 5';
$string['multiplicity'] = 'Multiplicity';
$string['needsjavascript'] = 'Drawing needs JavaScript.';
$string['negativepenalty'] = 'Deduction for wrong answers';
$string['negativepenalty_help'] = 'Share of the marks of a cell or another item taken off when its answer is wrong, from 0 to 1. Empty fields cost nothing, and the question never gets less than 0.';
$string['nonbonding'] = 'Nonbonding electrons';
$string['none'] = 'nothing';
$string['numberedstructure'] = 'Structure with numbered atoms. Use the arrow keys to go through its atoms and bonds.';
$string['numerictolerance'] = 'Tolerance (%)';
$string['numerictolerance_help'] = 'How far a value may be from the right one, in percent of the right value. Cells with their own "tolerance" ignore this.';
$string['optionalspecies'] = 'If needed, add on either side: {$a}. Leave the other fields empty.';
$string['otherelement'] = 'Other element';
$string['outcome_arrowheads'] = 'Right arrows, but whole and half heads are mixed up';
$string['outcome_arrows'] = 'The arrows are not right';
$string['outcome_atoms'] = 'Not the right atoms';
$string['outcome_blank'] = 'Not answered';
$string['outcome_carried'] = 'Right for your structure in the step before';
$string['outcome_chelate'] = 'A chelate is not bound with all its donor atoms, or cannot reach its positions';
$string['outcome_correct'] = 'Correct';
$string['outcome_delectrons'] = 'The number of d electrons is not right';
$string['outcome_different'] = 'Another molecule';
$string['outcome_electrons'] = 'The number of electrons in the structure is not right';
$string['outcome_enantiomer'] = 'The mirror image of the right structure';
$string['outcome_energyorder'] = 'The energies are not in the right order';
$string['outcome_follows'] = 'Right for your own answer above, which is not right';
$string['outcome_geometry'] = 'The geometry is not right';
$string['outcome_hund'] = 'Right levels, but electrons in a level are paired too early or not parallel';
$string['outcome_incorrect'] = 'Incorrect value';
$string['outcome_isomer'] = 'Right molecular formula, but the atoms are connected differently';
$string['outcome_levels'] = 'Electrons are in the wrong levels';
$string['outcome_ligands'] = 'Not the right ligands';
$string['outcome_missingunit'] = 'The unit is missing';
$string['outcome_multiple'] = 'Balanced, but not with the smallest whole numbers';
$string['outcome_noatoms'] = 'Not atoms of this structure';
$string['outcome_noelectrons'] = 'An arrow starts at an atom without electrons to give';
$string['outcome_nostructure'] = 'Depends on the Lewis structure, which is missing or not right';
$string['outcome_octet'] = 'The arrows give an atom too many electrons';
$string['outcome_onlyvalue'] = 'The volume is not right, the other value is';
$string['outcome_onlyvolume'] = 'The volume is right, the other value is not';
$string['outcome_partial'] = 'Partly right';
$string['outcome_possible'] = 'Follows the octet rule, but there is a better structure';
$string['outcome_reversed'] = 'An arrow points the wrong way. Arrows start at the electrons.';
$string['outcome_shells'] = 'Some atoms have too few or too many electrons';
$string['outcome_sigfigs'] = 'Correct value, wrong number of significant figures';
$string['outcome_someorder'] = 'Some of the energies are in the right order';
$string['outcome_spinstate'] = 'The diagram of the other spin state';
$string['outcome_stereo'] = 'Right bonds, but the stereochemistry differs';
$string['outcome_stereomissing'] = 'Right bonds, but some stereochemistry is not shown';
$string['outcome_unbalanced'] = 'Not balanced';
$string['outcome_unreadable'] = 'Not a number';
$string['outcome_unusable'] = 'The drawing cannot be read or compared';
$string['outcome_vacant'] = 'Some positions have no ligand';
$string['outcome_valence'] = 'Not the right structure, and an atom has too many bonds';
$string['outcome_wrongunit'] = 'The unit does not fit';
$string['peak'] = 'Peak';
$string['peaklabel'] = '{$a->spectrum}, peak {$a->letter} at {$a->position}';
$string['peakscaption'] = 'Peaks of the spectrum';
$string['phase_gas'] = 'Gas';
$string['phase_liquid'] = 'Liquid';
$string['phase_solid'] = 'Solid';
$string['phase_supercritical'] = 'Supercritical fluid';
$string['phaseat'] = 'Phase at {$a->temperature} K and {$a->pressure} bar';
$string['phasediagram'] = 'Phase diagram. Points of its lines are in the table.';
$string['pleasecorrect'] = 'Enter a number, with a known unit if needed. Use a decimal point. Check: {$a}';
$string['pleasecorrectatoms'] = 'Enter atoms of the structure with their numbers, such as C3, O4. Check: {$a}';
$string['pleasecorrectcoefficients'] = 'Enter coefficients as whole numbers, fractions such as 1/2 or decimals such as 0.5.';
$string['pleasecorrectlewis'] = 'Enter bond orders from 1 to 3, electrons as whole numbers, and charges such as +1, 0 or -1.';
$string['pleasedraw'] = 'Please draw a structure.';
$string['pleasedrawarrows'] = 'Please draw the curved arrows.';
$string['pleasefillall'] = 'Please fill in all fields.';
$string['pleasefillcoefficients'] = 'Please enter all coefficients, also when they are 1.';
$string['plotall'] = 'Whole spectrum';
$string['plotleft'] = 'Move to the left';
$string['plotneedsjavascript'] = 'The diagram needs JavaScript. The tables work without it.';
$string['plotright'] = 'Move to the right';
$string['plottools'] = 'Part of the spectrum that is shown';
$string['plotzoomin'] = 'Zoom in';
$string['plotzoomout'] = 'Zoom out';
$string['pluginname'] = 'Chemistry';
$string['pluginname_help'] = 'Students fill in ICE tables and calculated results, balance equations, work out Lewis structures, draw structures, mechanisms with curved arrows and syntheses, assign spectra, read titration curves, build complexes, fill crystal field diagrams, draw energy profiles, find rate laws, follow changes of a gas and read phase diagrams. Units are converted, and significant figures and stereochemistry can count.';
$string['pluginnameadding'] = 'Adding a chemistry question';
$string['pluginnameediting'] = 'Editing a chemistry question';
$string['pluginnamesummary'] = 'Drawing structures and mechanisms, assigning spectra, titration curves, complexes, crystal field diagrams, energy profiles, rate laws, phase diagrams, ICE tables, calculations with units and significant figures, balancing equations and Lewis structures.';
$string['point'] = 'Point';
$string['pointequivalence'] = 'Equivalence point';
$string['pointequivalencenumber'] = 'Equivalence point {$a}';
$string['pointhalf'] = 'Half-equivalence point';
$string['pointhalfnumber'] = 'Half-equivalence point {$a}';
$string['pointstart'] = 'Before titrant is added';
$string['pointvolume'] = 'After adding {$a} mL';
$string['potential'] = 'Potential (V)';
$string['pressure'] = 'pressure';
$string['pressureaxis'] = 'Pressure (bar)';
$string['pressurename'] = 'Pressure';
$string['privacy:metadata:telemetry'] = 'Steps in which a student worked on the answer to a chemistry question in an activity, if the site records them.';
$string['privacy:metadata:telemetry:actiontype'] = 'What happened: the page was opened or left, or the answer changed.';
$string['privacy:metadata:telemetry:delta'] = 'How the answer changed.';
$string['privacy:metadata:telemetry:eventtime'] = 'When it happened.';
$string['privacy:metadata:telemetry:questionattemptid'] = 'The attempt at the question.';
$string['privacy:metadata:telemetry:timereceived'] = 'When the server got the step.';
$string['privacy:metadata:telemetry:userid'] = 'The student who worked on the answer.';
$string['privacy:preference:defaultmark'] = 'Default mark of the last new chemistry question.';
$string['privacy:preference:enforcesigfigs'] = 'Whether the last new chemistry question checked significant figures.';
$string['privacy:preference:negativepenalty'] = 'Deduction for wrong answers in the last new chemistry question.';
$string['privacy:preference:numerictolerance'] = 'Tolerance of the last new chemistry question.';
$string['privacy:preference:penalty'] = 'Penalty for each wrong try in the last new chemistry question.';
$string['privacy:preference:sigfigtolerance'] = 'Accepted difference in significant figures in the last new chemistry question.';
$string['procedural'] = 'Rules for random variants (JSON)';
$string['procedural_help'] = 'Leave this empty if all students get the same task. Otherwise:

* <b>parameters</b> are drawn at random: from "min", "max" and "step", or from a list of "values". A list can hold sets of values that belong together, such as an acid with its Ka.
* <b>calculated</b> values follow from them, as in "x": "sqrt(ka*c)". A product is written as {"reaction": "pcc", "of": "alcohol"}.
* <b>conditions</b> such as "x < 0.05*c" must be met.
* <b>variants</b> is the number of variants, 20 if left out.

Write {{name}} where a value belongs, in the task and key, the question text, the feedback and the hints. {{name:3}} shows 3 significant figures, {{name:.2}} 2 decimal places, {{acid.ka}} a property of a set, and {{name:formula}} a chemical formula in the texts.';
$string['process_adiabatic'] = 'adiabatic (no heat)';
$string['process_isobaric'] = 'isobaric (constant pressure)';
$string['process_isochoric'] = 'isochoric (constant volume)';
$string['process_isothermal'] = 'isothermal (constant temperature)';
$string['profile_barrier'] = 'Energy from the start to the highest transition state';
$string['profile_change'] = 'Energy of the end minus energy of the start';
$string['profile_intermediates'] = 'Number of intermediates';
$string['profile_order'] = 'Order of the energies';
$string['profile_rate_step'] = 'Highest transition state, which determines the rate';
$string['profile_reverse_barrier'] = 'Energy from the end to the highest transition state (reverse reaction)';
$string['profilehelp'] = 'Enter the energy of each point. You can also click in the diagram above its name.';
$string['profileopen'] = 'Energy profile to complete. Its points are in the table below.';
$string['profileshown'] = 'Energy profile. Its points are in the table.';
$string['quantity_energy'] = 'Energy';
$string['quantity_enthalpy'] = 'Enthalpy';
$string['quantity_gibbs'] = 'Gibbs energy';
$string['rate_constant'] = 'Rate constant';
$string['rate_half_life'] = 'Half-life at the first concentration';
$string['rate_order'] = 'Order in {$a}';
$string['rate_plot'] = 'Plot that gives a straight line';
$string['rateplot_inverse'] = '1 / [{$a}] against time';
$string['rateplot_linear'] = '[{$a}] against time';
$string['rateplot_logarithm'] = 'ln [{$a}] against time';
$string['reactioncoordinate'] = 'Reaction coordinate';
$string['readphasediagrams'] = 'Let students read a phase diagram';
$string['readtitrations'] = 'Let students read a titration curve';
$string['recordedsteps'] = 'Recorded steps';
$string['recordingnotice'] = 'The steps of your work on this question are recorded. Teachers can look at them, for example if there is a disagreement about your answer.';
$string['redo'] = 'Redo';
$string['region'] = 'Region {$a}';
$string['regradefieldsdiffer'] = 'The versions have different answer fields.';
$string['regradevariantsdiffer'] = 'The random values of the versions do not fit together.';
$string['relativeintensity'] = 'Relative intensity (%)';
$string['replace'] = 'Replace';
$string['replacedefinition'] = 'The task and key below will be replaced with an example.';
$string['replacetitle'] = 'Replace the task';
$string['replacevariants'] = 'The task and key and the rules for random variants will be replaced with an example.';
$string['replayback'] = 'Step back';
$string['replaydifferent'] = 'The last recorded step does not lead to the submitted answer. Steps can be missing, for example after a lost connection or work in another browser.';
$string['replayhelp'] = 'The browser of the student reported these steps. They show how the answer came about. For the mark, only the submitted answer counts.';
$string['replaylink'] = 'Recorded steps of this answer';
$string['replaynoattempt'] = 'This attempt at a chemistry question does not exist.';
$string['replaynosteps'] = 'No steps were recorded for this answer.';
$string['replaynumber'] = 'Step {$a->number} of {$a->total}:';
$string['replayon'] = 'Step forward';
$string['replayplay'] = 'Play';
$string['replaysame'] = 'The recorded steps lead to the submitted answer.';
$string['replaystep'] = 'Step';
$string['replaytitle'] = 'Recorded steps: {$a->question}, {$a->user}';
$string['rightanswers'] = 'The right answers are:';
$string['rightdrawing'] = 'Right answer';
$string['row_change'] = 'Change';
$string['row_equilibrium'] = 'Equilibrium';
$string['row_initial'] = 'Initial';
$string['settingenforcesigfigs_desc'] = 'Whether new questions check significant figures.';
$string['settingnumerictolerance_desc'] = 'Tolerance of new questions in percent.';
$string['settingrecording'] = 'Record steps';
$string['settingrecording_desc'] = 'Record the steps in which students work on chemistry questions in quizzes and other activities, so that teachers can replay them in case of a dispute. Students see a notice. Check first whether your privacy rules allow it.';
$string['settingrecordingretention'] = 'Keep recorded steps';
$string['settingrecordingretention_desc'] = 'Older steps are deleted every night. With 0, they are kept as long as the attempt exists.';
$string['showvariants'] = 'Show 5 variants with right answers';
$string['sigfigtolerance'] = 'Accepted difference in significant figures';
$string['sigfigtolerance_help'] = 'With 1, an answer with one figure too many or too few still gets full marks.';
$string['site_backleft'] = 'back left';
$string['site_backright'] = 'back right';
$string['site_bottom'] = 'bottom';
$string['site_front'] = 'front';
$string['site_frontleft'] = 'front left';
$string['site_frontright'] = 'front right';
$string['site_left'] = 'left';
$string['site_lowerleft'] = 'lower left';
$string['site_lowerright'] = 'lower right';
$string['site_right'] = 'right';
$string['site_top'] = 'top';
$string['spectrum_carbon'] = '13C NMR';
$string['spectrum_infrared'] = 'IR';
$string['spectrum_mass'] = 'MS';
$string['spectrum_proton'] = '1H NMR';
$string['spectrumneedsmode'] = 'Spectra can only be added to a task with the mode "spectroscopy".';
$string['spectrumshown'] = 'Spectrum: {$a}. The table below lists its peaks.';
$string['spectrumstructure'] = 'Spectrum {$a}: structure with numbered atoms';
$string['startagain'] = 'Start again';
$string['starterarrows'] = 'Draw the arrows of the substitution';
$string['starterintermediate'] = 'Intermediate';
$string['starterproduct'] = 'Draw the product';
$string['starterproducts'] = 'Products';
$string['starterreactants'] = 'Reactants';
$string['starterretention'] = 'Hydroxide comes from the side opposite to bromine, so the configuration turns over.';
$string['starterreversed'] = 'Hydroxide has the electrons. The arrow starts at its lone pair.';
$string['startertransition'] = 'TS';
$string['startervariantfirst'] = 'First product';
$string['startervariantsecond'] = 'Second product';
$string['startingdrawing'] = 'Drawing that students start with';
$string['state'] = 'State';
$string['statenumber'] = 'State {$a}';
$string['stepadded'] = 'Added: {$a}.';
$string['stepchanged'] = 'Changed: {$a}.';
$string['stepemptied'] = 'emptied';
$string['steperror'] = 'Step {$a->number}: {$a->error}';
$string['stepfield'] = '{$a->field}: {$a->change}';
$string['steplate'] = '(arrived {$a} later)';
$string['stepleave'] = 'Left the page.';
$string['stepmissing'] = '(Missing steps before this one: {$a}.)';
$string['stepmoved'] = 'Moved: {$a}.';
$string['stepname'] = '{$a->step}: {$a->name}';
$string['stepnumber'] = 'Step {$a}';
$string['stepopen'] = 'Opened the page.';
$string['stepopenother'] = 'Opened the page. The answer differs from the one in the step before.';
$string['stepremoved'] = 'Removed: {$a}.';
$string['stepsame'] = 'No visible change.';
$string['stepunreadable'] = 'This change cannot be shown because steps before it are missing.';
$string['structure'] = 'Structure';
$string['structureshown'] = 'Structure with the formula {$a}. Use the arrow keys to go through its atoms and bonds.';
$string['tablecaption'] = 'Values to fill in';
$string['taskcleanup'] = 'Delete old recorded steps';
$string['taskheader'] = 'Chemistry task';
$string['temperature'] = 'Temperature';
$string['time'] = 'Time';
$string['titrantvolume'] = 'Volume of titrant (mL)';
$string['titrationaxes'] = 'Empty diagram for the points of the titration curve';
$string['titrationcurve'] = 'Titration curve. Its values are in the table below.';
$string['titrationhelp'] = 'Enter the values. You can also choose a point in the table and then click in the diagram.';
$string['toolarrowfull'] = 'Arrow for an electron pair';
$string['toolarrowhalf'] = 'Arrow for a single electron';
$string['toolbenzene'] = 'Benzene ring';
$string['toolelement'] = 'Element {$a}';
$string['toolerase'] = 'Erase';
$string['toolminus'] = 'Charge −1';
$string['toolmove'] = 'Move';
$string['toolplus'] = 'Charge +1';
$string['toolring5'] = 'Ring of five atoms';
$string['toolring6'] = 'Ring of six atoms';
$string['tools'] = 'Drawing tools';
$string['toolsarrows'] = 'Curved arrows';
$string['toolsatoms'] = 'Atoms and charges';
$string['toolsbonds'] = 'Bonds';
$string['toolsedit'] = 'Edit';
$string['toolsrings'] = 'Rings';
$string['transitionat'] = 'Temperature at which the gas forms at {$a} bar';
$string['transitionstate'] = 'transition state';
$string['transmittance'] = 'Transmittance (%)';
$string['unbalancedin'] = 'Not balanced: {$a}';
$string['undo'] = 'Undo';
$string['unichem:replay'] = 'Replay the recorded steps of students in chemistry questions';
$string['unreadabledrawing'] = 'Drawing that cannot be read';
$string['valenceignore'] = 'Do not point them out';
$string['valencelinter'] = 'Atoms with too many bonds';
$string['valencelinter_help'] = 'Such atoms can be marked while students draw, or only be named in the result. A structure that is not right gets no marks either way.';
$string['valencereview'] = 'Name them in the result only';
$string['valencewarn'] = 'Mark them while students draw';
$string['variant_acid'] = 'Weak acids';
$string['variant_field'] = 'Crystal fields of ions';
$string['variant_rate'] = 'Rate constants';
$string['variant_structure'] = 'Molecules to draw';
$string['variant_synthesis'] = 'Syntheses';
$string['variant_titration'] = 'Titrations';
$string['variantexamples'] = 'Examples with random values:';
$string['variantnumber'] = 'Variant {$a}';
$string['variantsheader'] = 'Random variants';
$string['variantsshown'] = 'Variants {$a->first} to {$a->last} of {$a->total}';
$string['volume'] = 'volume';
$string['volumeaxis'] = 'Volume (L)';
$string['withunit'] = 'with unit';
$string['withunits'] = '{$a->name} ({$a->unit})';
