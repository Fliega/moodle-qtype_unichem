# Chemistry (qtype_unichem)

![Moodle 4.5 to 5.3](https://img.shields.io/badge/Moodle-4.5%20to%205.3-f98012)
![PHP 8.1+](https://img.shields.io/badge/PHP-8.1%2B-777bb4)
![License GPL v3 or later](https://img.shields.io/badge/license-GPL%20v3%2B-blue)
[![Moodle Plugin CI](https://github.com/Fliega/moodle-qtype_unichem/actions/workflows/ci.yml/badge.svg)](https://github.com/Fliega/moodle-qtype_unichem/actions/workflows/ci.yml)

A Moodle question type for university chemistry. It covers structures, mechanisms, syntheses, spectra,
titration curves, complexes, crystal field diagrams, energy profiles, rate laws, phase diagrams, ICE tables, calculations with
units, balancing equations and Lewis structures. Everything runs on your Moodle server, without external services.

## What it does

- **ICE tables and calculated results:** students fill in the cells of a table and single results such as a pH.
- **Units:** answers in any unit of the same kind are converted, for example mM, mol/L or mol dm-3 for M.
- **Significant figures:** a right value with the wrong number of figures gets 80% of the marks for its cell. For pH and
  other logarithms, the decimal places are checked.
- **Equations:** students enter the coefficients. In acidic or basic media they also decide where water, H+ or OH- goes.
  The right coefficients are calculated, so authors only write the formulas.
- **Lewis structures:** students give the valence electrons, bond orders, nonbonding electrons and formal charges of a
  molecule whose connections are shown. It does not matter which of several equivalent atoms gets the double bond.
- **Structures:** students draw molecules with the mouse, a finger or the keyboard. It does not matter how a structure is
  turned or where the double bonds of a benzene ring are. Stereochemistry can count.
- **Mechanisms and syntheses:** students draw curved arrows, products and intermediates in several steps. In a synthesis, a
  step can count as right if it follows from a wrong structure in the step before.
- **Spectra:** students assign the peaks of NMR, IR and mass spectra to the atoms of a structure, or find the structure.
  Atoms that are equivalent by symmetry count as the same. Authors can import JCAMP-DX files.
- **Titration curves:** students read pH or potential and volume from a calculated curve, or work them out without it.
- **Complexes:** students build complexes and choose between isomers, or work out isomer, chirality, number of stereoisomers and
  point group. It does not matter how a complex is turned. The mirror image and other isomers are recognised.
- **Crystal field diagrams:** students fill the d orbitals and give the spin state, unpaired electrons, stabilisation energy and
  magnetic moment. Everything is calculated from the ion, so authors only choose it.
- **Energy profiles:** students place states and transition states on an axis, or read barriers from a profile. The order of the
  energies can count on its own.
- **Rate laws and Arrhenius plots:** students find orders, rate constant, half-life and activation energy from measured values.
- **Changes of a gas and phase diagrams:** students find states, work, heat and efficiency of a path in the diagram of pressure
  against volume, name the regions of a phase diagram and find transition temperatures.
- **Typical mistakes:** authors name mistakes and give each its own feedback. The quiz statistics show how often they occur.
- **Random variants:** students get different values, substances or structures in the same question. Authors see variants with their
  right answers before saving.
- **Recorded steps:** if the site wants it, the steps of a student's work are recorded. Teachers can replay them in a dispute.
- **Report of mistakes:** teachers see how many students of a quiz or a group made which mistakes.
- **Unsent work:** a drawing that did not reach the server comes back after a reload in the same browser tab.
- **Visual editor:** authors start from one of 45 templates, change it in forms, tables and drawings, and see problems and a
  preview while they work.
- **Comparison with the right answer:** the review marks wrong, missing and turned parts of a structure or complex next to the
  right one, and draws the student's energy profile into the right one.
- **Moodle App:** tables, calculations and choices work in the app. See [Moodle App](#moodle-app).
- **Partial marks:** every cell has a weight and its own feedback. Wrong answers can cost marks.
- **No answers in the page:** right values, tolerances and weights never reach the browser before the review.

![Editor with the task, its problems and a preview](docs/screenshots/studio.png)

![Review with the student's structure next to the right one](docs/screenshots/comparison.png)

## Write a question

1. Create a question of the type *Chemistry*. It starts with a working example.
2. *Templates* shows examples for every kind of task, with search. Choose one, or change *Kind of task* and add the parts you need.
3. Change the values in the form. Tables can be edited like a spreadsheet, and structures, arrows and complexes are drawn. The line
   above the editor tells whether the task has problems, and where.
4. *Preview* shows the task and the right answers. *Undo the last change* takes back up to 50 changes, also a replaced task.

*Task as JSON* shows the same task as text, to copy it to other questions or to write it with other tools. The next sections
describe this format; the forms use the same properties.

## Review

If the review options of the quiz show the right answer, students see their own answer next to it for each part that is not right.
Drawings are laid over the closest right structure:

| Mark | Meaning |
| --- | --- |
| Red, dashed | Atom, bond or arrow that is too much or different |
| Blue, solid | Atom, bond or arrow of the right structure that is missing |
| Orange, dotted | Atom with another configuration, or without one |

The same differences are listed as text with the numbers of the atoms. In complexes, the right one is turned so that it fits best,
and rings mark the positions that differ.

## Definition

The editor keeps a task as JSON.

| Property | Meaning |
| --- | --- |
| `mode` | `stoichiometry` for the parts below, `structure` for [structures to draw](#structures-to-draw), `mechanism` for [mechanisms and syntheses](#mechanisms-and-syntheses), `spectroscopy` for [spectra and titration curves](#spectra-and-titration-curves), `inorganic` for [complexes and crystal fields](#complexes-and-crystal-fields), `kinetics` for [kinetics and thermodynamics](#kinetics-and-thermodynamics) |
| `reaction_display` | Equation above the task. Write charges with a caret, as in `SO4^2-`. |
| `ice_table_cells` | List of up to 100 cells |
| `equation` | Equation to balance |
| `lewis` | Lewis structure |

A task with the mode `stoichiometry` needs at least one of the last three and can combine them.

| Cell property | Meaning |
| --- | --- |
| `cell_id` | Unique id: a letter, then letters, digits and underscores, up to 28 characters |
| `row`, `column` | Position in the table |
| `label` | Name of a single result, or another name for a table cell |
| `given` | Text shown in the cell; cells without it are filled in by students |
| `expected` | Right value, as text if `sigfigs` is used |
| `unit` | Unit of the right value. `pH`, `pOH`, `pKa`, `pKb`, `pKw` and `pKsp` mark logarithms. |
| `unit_shown` | `true` prints the unit next to the field; otherwise students have to give it |
| `sigfigs` | Significant figures, or decimal places for logarithms |
| `weight` | Relative weight, 1 by default |
| `tolerance` | Accepted difference in `unit`; replaces the tolerance in percent |
| `feedback` | Shown when the answer is not fully right |

| Property of `equation` | Meaning |
| --- | --- |
| `reaction` | Equation without coefficients, with spaces around `+` and the arrow (`->`, `=>` or `<=>`) |
| `medium` | `acidic` lets students add H+ and water, `basic` OH- and water; `none` by default |
| `reduced` | `false` gives full marks for multiples and fractions too; otherwise they get 80% |
| `weight`, `feedback` | As for cells |

```json
{
    "mode": "stoichiometry",
    "equation": {"reaction": "MnO4^- + Fe^2+ -> Mn^2+ + Fe^3+", "medium": "acidic"}
}
```

Half reactions work with the electron as `e^-`. Hydrates are written as `CuSO4.5H2O`.

| Property of `lewis` | Meaning |
| --- | --- |
| `structures` | Right structures as SMILES: first the key, then others that get full marks, such as resonance structures |
| `ask` | Weights of what students fill in: `electrons`, `structure`, `charges`. Only `structure` by default |
| `name` | Formula shown to students |
| `feedback` | As for cells |

```json
{
    "mode": "stoichiometry",
    "lewis": {
        "name": "OCN^-",
        "structures": ["[O-]C#N", "O=C=[N-]"],
        "ask": {"electrons": 1, "structure": 2, "charges": 1}
    }
}
```

Without `structure` in `ask`, the bonds and electrons are shown and students only find the formal charges. A structure
that follows the octet rule but is not in the list gets half marks. Formal charges are checked against the student's own
structure; the setting *Check answers against earlier ones* turns this off.

### Structures to draw

| Property of `drawing` | Meaning |
| --- | --- |
| `structures` | Right structures as SMILES or as drawings: first the key, then others that get full marks |
| `initial_canvas` | Drawing that students start with |
| `name` | Text above the drawing area |
| `resonance` | `true` gives full marks for resonance structures of the right ones, which are found automatically |
| `misconceptions` | [Typical mistakes](#typical-mistakes) |
| `weight`, `feedback` | As for cells |

```json
{
    "mode": "structure",
    "drawing": {"name": "(R)-butan-2-ol", "structures": ["C[C@@H](O)CC"]}
}
```

The drawing area on the editing form changes a right structure or the starting drawing. It also imports SMILES and MOL
files. These settings are under *Drawing*:

- *Check stereochemistry*: the right bonds with other stereochemistry get half marks. Double bonds that the key leaves open
  can have any geometry.
- *Atoms with too many bonds* can be marked while students draw, only be named in the result, or not be pointed out.

Keys in the drawing area: the arrow keys go to the next atom or bond, `1` `2` `3` `W` `D` add or change bonds, letters change
the element, `+` and `-` the charge, and `A` `6` `5` add rings. The full list is below each drawing area.

In mechanisms, `M` starts and ends the arrow of an electron pair, `K` that of a single electron.

### Mechanisms and syntheses

The mode `mechanism` has a list of up to 10 `steps`. Each step has its own drawing area.

| Property of a step | Meaning |
| --- | --- |
| `task` | `arrows` for curved arrows on a given structure, `structure` for a structure (default), `both` for a structure with arrows |
| `structures` | Right answers as for `drawing`. With arrows they must be drawings, made on the editing form. |
| `reagents` | Text shown with the step, such as `NaBH4, CH3OH` |
| `transform` | Reaction that leads from the step before to this one, from the list below |
| `initial_canvas`, `resonance`, `name`, `weight`, `feedback`, `misconceptions` | As for `drawing`; `arrows` steps have no `initial_canvas` |

```json
{
    "mode": "mechanism",
    "steps": [
        {"name": "Intermediate", "reagents": "H2O, H2SO4", "structures": ["CC(O)C"]},
        {"name": "Product", "reagents": "PCC", "structures": ["CC(=O)C"], "transform": "pcc"}
    ]
}
```

**Arrows** get partial marks: the share of right arrows, less if there are too many. An arrow with the
wrong kind of head does not count. Wrong heads, arrows that start without electrons and full octets are pointed out. With `both`, structure and
arrows count half each. An `arrows` step shows its structure to students, so use `both` where that would give away an earlier
answer.

**Errors carried forward:** if the step before is wrong, a step with `transform` also gets full marks for what the reaction
makes of the student's own structure, up to 60 atoms. The setting *Check answers against earlier ones* turns this off.

| Reaction | Names for `transform` |
| --- | --- |
| Oxidation | `pcc`, `jones` |
| Reduction | `nabh4`, `lialh4`, `h2`, `lindlar` |
| Addition to double bonds | `hydration`, `hydroboration`, `hcl`, `hbr`, `hbr_peroxide`, `br2` |
| Substitution | `socl2`, `pbr3`, `naoh`, `nacn` |
| Carbonyl compounds | `memgbr`, `hydrolysis`, `methanol` |

These are textbook rules for common functional groups. The form refuses a `transform` that does not lead to the right structure.

### Spectra and titration curves

The mode `spectroscopy` has up to 6 `spectra`, a `titration`, or both. It can also contain `ice_table_cells` and a `drawing`
as described above, for example to ask for the structure that belongs to the spectra.

```json
{
    "mode": "spectroscopy",
    "spectra": [{
        "type": "1H_NMR",
        "frequency_mhz": 400,
        "structure": "CCOC(=O)C",
        "peaks": [
            {"peak_id": "ch2", "position": 4.12, "multiplicity": "q", "j_hz": 7.1, "integration": 2, "atoms": [2]},
            {"peak_id": "ac", "position": 2.04, "multiplicity": "s", "integration": 3, "atoms": [6]}
        ]
    }]
}
```

| Property of a spectrum | Meaning |
| --- | --- |
| `type` | `1H_NMR`, `13C_NMR`, `IR` or `MS` |
| `structure` | Structure with numbered atoms, as SMILES or drawing, up to 60 atoms |
| `peaks` | Up to 60 peaks |
| `trace` | Measured curve, added by the import. Without it the spectrum is drawn from the peaks. |
| `name`, `frequency_mhz`, `solvent`, `molecular_formula` | Shown to students |

| Property of a peak | Meaning |
| --- | --- |
| `peak_id` | Unique id: a letter, then letters, digits and underscores, up to 20 characters |
| `position` | Shift in ppm, wavenumber or m/z |
| `atoms` | Numbers of the right atoms, as shown on the editing form. Peaks without it are only shown. |
| `multiplicity`, `j_hz`, `integration` | For proton spectra: such as `s`, `dd` or `br s`; one coupling or a list; number of protons |
| `intensity` | Height from 0 to 100, for the other types |
| `weight`, `feedback` | As for cells |

For NMR peaks, every atom counts by itself, so part of the atoms gets part of the marks. The atoms of an IR or MS peak, such
as the two ends of a bond, only count together. Students choose atoms in the structure or type them, as in `C2, C3`.

**Import:** paste a JCAMP-DX file on the editing form. The spectrum is added to the definition with the highest peaks, up to 20,
or with the peak table of the file. Then add the structure and the atoms.

```json
{
    "mode": "spectroscopy",
    "titration": {
        "type": "acid_base",
        "analyte": {"kind": "acid", "pka": [4.76], "concentration": 0.1, "volume_ml": 25},
        "titrant": {"concentration": 0.1},
        "max_volume_ml": 50,
        "points": [{"point_id": "eq", "at": "equivalence"}, {"point_id": "end", "volume_ml": 40}]
    }
}
```

| Property of `titration` | Meaning |
| --- | --- |
| `type` | `acid_base` or `redox` |
| `analyte` | `concentration` in mol/L and `volume_ml`. Acid-base: `kind` (`acid` or `base`) and up to 4 rising `pka` values; for a base, those of its conjugate acids. An empty list means strong. Redox: `e0` in volts and `electrons`. |
| `titrant` | `concentration`, for redox also `e0` and `electrons`. Acids are titrated with a strong base, bases with a strong acid. |
| `max_volume_ml` | End of the volume axis |
| `show_curve` | `false` hides the curve until the review |
| `tolerance` | `volume_ml` and `value`. By default 2% of the axis, and 0.5 for pH or 0.05 V |
| `points` | Up to 10 points: `point_id`, then `at` (`start`, `half_equivalence`, `equivalence`, with `number` for later ones) or `volume_ml`; also `label`, `weight`, `feedback` |

The right values are calculated for 25 °C without activity coefficients. A point with a right volume and a wrong value, or the
other way round, gets half marks.

### Complexes and crystal fields

A task with the mode `inorganic` has at least one of `complex`, `crystal_field` and `ice_table_cells`.

```json
{
    "mode": "inorganic",
    "complex": {
        "metal": "Co",
        "geometry": "octahedral",
        "ligands": ["Cl^-", "NH3", {"name": "en", "donors": ["N", "N"]}],
        "positions": {
            "top": "Cl^-", "bottom": "en a", "frontleft": "en a", "frontright": "Cl^-", "backright": "en b", "backleft": "en b"
        },
        "ask": {"structure": 2, "chirality": 1}
    },
    "crystal_field": {
        "metal": "Co", "oxidation_state": 3, "geometry": "octahedral", "spin_state": "low",
        "ask": {"diagram": 2, "unpaired": 1}
    }
}
```

| Property of `complex` | Meaning |
| --- | --- |
| `name` | Text above the picture, such as a formula |
| `metal` | Symbol of the central atom |
| `geometry` | `linear`, `trigonal_planar`, `tetrahedral`, `square_planar`, `trigonal_bipyramidal`, `square_pyramidal` or `octahedral` |
| `choose_geometry` | `true` lets students choose the geometry too |
| `ligands` | Up to 10 ligands to choose from; add some that do not belong. A chelate has a `name` and two or three `donors`, in the order in which they are connected. |
| `positions` | The right complex: a ligand for each position. For chelates, a letter tells several of them apart (`en a`, `en b`), and a donor atom follows if they differ (`gly a N`). |
| `ask` | Weights of what students are asked for: `structure` (the complex itself, 1 by default), `isomer` (cis, trans, fac or mer), `isomers` (number of stereoisomers), `chirality`, `point_group`. Without `structure`, the complex is shown. |
| `feedback` | As for cells |

| Geometry | Positions |
| --- | --- |
| `linear` | `left`, `right` |
| `trigonal_planar` | `top`, `lowerleft`, `lowerright` |
| `tetrahedral` | `top`, `left`, `front`, `backright` |
| `square_planar` | `frontleft`, `frontright`, `backright`, `backleft` |
| `trigonal_bipyramidal` | `top`, `bottom`, `left`, `frontright`, `backright` |
| `square_pyramidal` | `top`, `frontleft`, `frontright`, `backright`, `backleft` |
| `octahedral` | `top`, `bottom`, `frontleft`, `frontright`, `backright`, `backleft` |

The right ligands in another arrangement get half marks, and so does the mirror image unless *Check stereochemistry* is off. Turn
it off when a question asks for a chiral complex without saying which mirror image. The point group is that of the drawn
arrangement, with ligands as points and chelates as flat bridges.

| Property of `crystal_field` | Meaning |
| --- | --- |
| `name` | Text above the diagram; the ion by default |
| `metal`, `oxidation_state` | A transition metal of groups 3 to 12 (lutetium stands for group 3 in period 6), and a whole number |
| `geometry` | `octahedral`, `tetrahedral`, `square_planar`, `square_pyramidal` or `trigonal_bipyramidal` |
| `spin_state` | `high` or `low`; needed if they differ |
| `ask` | Weights of `diagram` (1 by default), `spin`, `unpaired`, `cfse` (stabilisation energy in units of the splitting, without pairing energy, with either sign; octahedral and tetrahedral only) and `moment` (from the spin alone, in Bohr magnetons) |
| `feedback` | As for cells |

Levels that are right but break Hund's rule get half marks. With *Carry errors forward*, answers that fit the student's own wrong
diagram or isomer count as right.

### Kinetics and thermodynamics

A task with the mode `kinetics` has at least one of `profile`, `rate_law`, `arrhenius`, `gas_path`, `phase_diagram` and
`ice_table_cells`. All answers are calculated from the
data, and each part has `name`, `feedback`, `tolerance` and `ask`, the weights of what students are asked for.

```json
{
    "mode": "kinetics",
    "profile": {
        "points": [
            {"point_id": "reactants", "label": "Reactants", "energy": 50, "locked": true},
            {"point_id": "ts1", "label": "TS 1", "energy": 145, "transition": true},
            {"point_id": "intermediate", "label": "Intermediate", "energy": 85},
            {"point_id": "ts2", "label": "TS 2", "energy": 115, "transition": true},
            {"point_id": "products", "label": "Products", "energy": 20}
        ],
        "constraints": ["ts1 > ts2", "intermediate > reactants", "products < reactants"],
        "ask": {"points": 4, "order": 1, "barrier": 1}
    }
}
```

| Property of `profile` | Meaning |
| --- | --- |
| `points` | 2 to 15 points in the order of the reaction: `point_id`, `energy`, and optionally `label`, `transition` (transition state), `locked` (given), `tolerance`, `weight`, `feedback` |
| `quantity`, `unit`, `range` | `energy`, `enthalpy` or `gibbs`; `kJ/mol` by default; ends of the axis |
| `constraints` | Conditions for the order, such as `ts1 > ts2` or `ts1 - reactants > 40` |
| `ask` | `points` (1 by default), `order` (the conditions), `barrier`, `reverse_barrier`, `change`, `rate_step` (highest transition state), `intermediates` (their number). Without `points` and `order`, the profile is shown. |
| `tolerance` | In the unit of the energies, by default 3% of the axis |

| Property of `rate_law` | Meaning |
| --- | --- |
| `reactants` | Names of up to 3 reactants |
| `experiments` | Initial rates: a list with `concentrations`, one for each reactant, and the `rate`; or |
| `series` | `times` and `concentrations` of a single reactant |
| `concentration_unit`, `time_unit` | Units of the values |
| `ask` | `orders` (1 by default), `constant`, and for a series `plot` (the one that gives a line) and `half_life`. Students give the rate constant with its unit. |

| Property of `arrhenius` | Meaning |
| --- | --- |
| `temperatures`, `constants` | Up to 30 pairs of values |
| `temperature_unit`, `constant_unit` | `K` (default) or `°C`; `s^-1` by default |
| `show_plot` | `false` shows only the table |
| `ask` | `energy` (activation energy, 1 by default), `slope`, `intercept`, and `constant` at the temperature `at` |

| Property of `gas_path` | Meaning |
| --- | --- |
| `gas` | `monatomic` or `diatomic`; ideal, with reversible changes |
| `start` | `volume_l` and `pressure_bar` |
| `steps` | Up to 8 changes: `process` (`isothermal`, `adiabatic`, `isobaric` or `isochoric`) with the new `volume_l` or `pressure_bar`, or `to_start` in the last one to close a cycle; optionally `label` |
| `axes` | Largest `volume_l` and `pressure_bar` of the diagram |
| `ask` | `states` (1 by default), `processes` (which kind each change is), `work` done by the gas, `heat` taken up, `energy` (change of the internal energy), `efficiency` of a cycle |

| Property of `phase_diagram` | Meaning |
| --- | --- |
| `triple`, `critical` | `temperature_k` and `pressure_bar` of both points |
| `melting_slope` | Slope of the melting line in bar/K, negative for water |
| `sublimation_heat` | In kJ/mol |
| `boiling_point` | In K at 1.01325 bar. It improves the vapour pressure of substances such as water. |
| `axes` | Lowest and highest `temperature_k` and `pressure_bar`; the pressure is drawn on a logarithmic scale |
| `points` | Up to 10 points: `point_id`, `temperature_k`, `pressure_bar`, `label`, `weight`, `feedback` |
| `ask` | `regions` (1 by default), `points` (phase at each point), `transition` (temperature of the change to a gas at `transition_pressure`) |
| `tolerance` | In K, by default 1.5% of the axis |

For rate laws, Arrhenius plots and changes of a gas, `tolerance` is in percent: by default that of the question, but at least 5%.
With *Check answers against earlier ones*, results that fit the student's own profile, orders or states count as right.

### Typical mistakes

`misconceptions` is a list of up to 20 mistakes for a drawing or a step. An answer that is not fully right and matches one
shows its feedback and is counted under its code.

| Property | Meaning |
| --- | --- |
| `code` | Name in the statistics: letters, digits and underscores |
| `structure` | The wrong answer as SMILES or drawing. In `arrows` steps, a drawing with the wrong arrows. |
| `feedback` | Shown to students instead of the general feedback of the item |

### Report of mistakes

*Typical mistakes in chemistry questions* below each report of a quiz (*Results*) shows how many students made which mistake.

- Mistakes that the author named with a code come first, then results such as a wrong unit or a mirror image.
- Finished attempts count, with the last answer to each question. Each student counts once for each mistake, and all versions
  of a question count together.
- With groups, teachers see the chosen group. The numbers are kept for 15 minutes; *Count again* brings them up to date.
- The table can be downloaded. The codes also appear in the core statistics of the quiz.

### Random variants

The field *Rules for random variants* is empty for questions that are the same for all students. Otherwise it holds JSON:

```json
{
    "variants": 20,
    "parameters": {
        "acid": {"values": [
            {"formula": "CH3COOH", "ka": 1.8e-5},
            {"formula": "HCOOH", "ka": 1.8e-4}
        ]},
        "c": {"min": 0.1, "max": 0.5, "step": 0.05}
    },
    "calculated": {
        "x": "(-acid.ka + sqrt(acid.ka^2 + 4*acid.ka*c)) / 2",
        "ph": "-log(x)"
    },
    "conditions": ["x < 0.05*c"]
}
```

| Property | Meaning |
| --- | --- |
| `variants` | Number of variants, 1 to 100, 20 by default. There are fewer if there are not enough different combinations. |
| `parameters` | Values to draw: a range with `min`, `max` and `step`, or a list of `values`. A list has numbers, texts such as SMILES, or sets of values that belong together. |
| `calculated` | Values that follow from others. Each can use the ones before it. |
| `conditions` | Comparisons with `<`, `>`, `<=`, `>=`, `=` or `!=` that a combination must meet |

Calculations have `+ - * / ^`, brackets and the functions `sqrt`, `exp`, `ln`, `log` (base 10), `abs`, `round`, `min` and
`max`. Combinations without a result, as in a division by zero, are left out. The product of a reaction is written as
`"ketone": {"reaction": "pcc", "of": "alcohol"}`, with the reactions of
[mechanisms and syntheses](#mechanisms-and-syntheses).

Placeholders show where the values go, in the definition, the question text, the general feedback and the hints:

| Placeholder | Result |
| --- | --- |
| `{{c}}` | The value. Alone in quotes, as in `"concentration": "{{c}}"`, it counts as a number. |
| `{{c:3}}` | With 3 significant figures, for `expected` values with `sigfigs` |
| `{{ph:.2}}` | With 2 decimal places |
| `{{acid.ka}}` | A property of a set |
| `{{acid.formula:formula}}` | As a chemical formula; only needed in texts |

*Show 5 variants with right answers* shows them before saving. The same rules always give the same variants. All variants must have
the same answer fields; the form checks every one of them.

An attempt keeps its values. After a correction, it can be graded again with the new version if that has the same parameters. In a
list of sets, the first property tells which set belongs to the attempt, so its other properties can be corrected.

## How answers are read

- `2.1e-3`, `2.1 x 10^-3` and `2.1×10⁻³` are the same number.
- Coefficients can be whole numbers, fractions such as `1/2` or decimals such as `0.5`.
- Charges are read with the sign before or after the number: `+1`, `1+`, `-`.
- A decimal comma is accepted unless it could separate thousands: `0,25` is read, `1,000` is not.
- `J/mol K` is read as `J/(mol K)`.
- In a whole number such as `100`, the zeros at the end may or may not be significant. Both readings are accepted.

## Recorded steps

Recording is off after the installation. Turn on *Record steps* in the settings of the plugin, after checking whether your privacy
rules allow it. It works in quizzes and other activities, not in the preview of the question bank.

- Students see a notice below each question that is recorded.
- The browser notes when the page is opened or left and how the answer changes. It sends the steps about every half minute and
  when the page is left. After a lost connection, they are sent later from the same browser tab.
- In the review of an attempt, *Recorded steps of this answer* opens the replay with a slider, a play button and a list of all
  steps with their times. It says whether the steps lead to the submitted answer.
- The browser of the student reports the steps, so they are an explanation and no proof. They never influence the mark.
- Up to 3000 steps or 2 MB are kept for each answer. They are deleted after 180 days (*Keep recorded steps*) or when the
  attempt is deleted. Course backups do not contain them.

## Moodle App

Values, units, choices and coefficients can be entered in the app. Drawing areas and diagrams are replaced with a hint to open the
question in a web browser, and what was drawn there is kept. For quizzes with structures or diagrams, tell students to use a
browser.

## Requirements

- Moodle 4.5 LTS to 5.3
- PHP 8.1 or later (as required by your Moodle version)

## Installation

1. Copy the plugin to `question/type/unichem` in your Moodle code (Moodle 5.1 and later:
   `public/question/type/unichem`).
2. Visit *Site administration > Notifications* to finish the installation.
3. Optionally set the defaults for new questions under *Site administration > Plugins > Question types > Chemistry*.

To uninstall, delete all chemistry questions, then uninstall the plugin under *Site administration > Plugins > Plugins
overview*.

## Capabilities, services and privacy

The plugin contacts no other server.

| Capability | Allows | Default roles |
| --- | --- | --- |
| `qtype/unichem:replay` | Replay the recorded steps of students, in quizzes together with `mod/quiz:viewreports` | Manager, teacher |

The report of mistakes needs `mod/quiz:viewreports`.

| Web service | Use |
| --- | --- |
| `qtype_unichem_read_structure` | Turns SMILES and MOL files into drawings, for authors |
| `qtype_unichem_read_spectrum` | Reads JCAMP-DX files, for authors |
| `qtype_unichem_check_definition` | Finds problems of a task, for authors |
| `qtype_unichem_read_template` | Reads a template, for authors |
| `qtype_unichem_record_steps` | Stores the steps of the user's own attempts if recording is on |

The privacy provider exports and deletes recorded steps. Looking at a replay or at the report, or downloading it, is logged. Imported files are not
stored; only the reduced curve and the peaks are. Unsent drawings are kept in the session storage of the browser tab. Attempts are stored by the question
engine, which also exports and deletes them for privacy requests. When the site remembers question defaults, the settings
of the last new chemistry question are kept as user preferences, which the privacy provider exports.

## Limitations

- The Moodle App cannot show drawing areas and diagrams.
- Random variants cannot move the places of a drawing; use SMILES for structures that differ.
- Drawing needs JavaScript. Double bonds in large rings are drawn as cis; import a MOL file for trans ones.
- MOL files of version V3000, allenes and square planar centres are not supported.
- Lewis structures are entered as numbers in tables, for main group elements only.
- Lone pairs are not drawn; an arrow from an atom takes its lone pair. A drawing holds up to 8 arrows.
- Stereocentres that a `transform` creates can have any configuration.
- JCAMP-DX: one-dimensional 1H, 13C, IR and mass spectra. FIDs and two-dimensional spectra are not supported.
- Redox titrations assume half reactions with equal numbers of oxidised and reduced particles, at constant pH.
- Complexes have one metal and up to six positions. Chelates with more than three donor atoms are not supported, and there are no
  intermediate spin states. The picture of a complex needs JavaScript; the fields work without it.
- Rate laws have the form k[A]^a[B]^b. Gases are ideal. Phase diagrams have one solid phase, and their lines are approximations.

## Roadmap

- Drawing in the Moodle App
- Lone pairs in drawings

## License

GNU GPL v3 or later. Copyright 2026 [Fliega](https://github.com/Fliega). Use at your own risk.
