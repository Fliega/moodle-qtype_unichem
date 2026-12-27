# Task definitions

Reference for the JSON definition of each kind of task, with all properties and limits.

## Structure of a definition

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

## Structures to draw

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

- *Check stereochemistry*: the right bonds with other stereochemistry get half marks. Double bonds that the key leaves
  open can have any geometry.
- *Atoms with too many bonds* can be marked while students draw, only be named in the result, or not be pointed out.

Keys in the drawing area: the arrow keys go to the next atom or bond, `1` `2` `3` `W` `D` add or change bonds, letters
change the element, `+` and `-` the charge, and `A` `6` `5` add rings. The full list is below each drawing area.

In mechanisms, `M` starts and ends the arrow of an electron pair, `K` that of a single electron.

## Mechanisms and syntheses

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

**Arrows** get partial marks: the share of right arrows, less if there are too many. An arrow with the wrong kind of
head does not count. Wrong heads, arrows that start without electrons and full octets are pointed out. With `both`,
structure and arrows count half each. An `arrows` step shows its structure to students, so use `both` where that would
give away an earlier answer.

**Errors carried forward:** if the step before is wrong, a step with `transform` also gets full marks for what the
reaction makes of the student's own structure, up to 60 atoms. The setting *Check answers against earlier ones* turns
this off.

| Reaction | Names for `transform` |
| --- | --- |
| Oxidation | `pcc`, `jones` |
| Reduction | `nabh4`, `lialh4`, `h2`, `lindlar` |
| Addition to double bonds | `hydration`, `hydroboration`, `hcl`, `hbr`, `hbr_peroxide`, `br2` |
| Substitution | `socl2`, `pbr3`, `naoh`, `nacn` |
| Carbonyl compounds | `memgbr`, `hydrolysis`, `methanol` |

These are textbook rules for common functional groups. The form refuses a `transform` that does not lead to the right
structure.

## Spectra and titration curves

The mode `spectroscopy` has up to 6 `spectra`, a `titration`, or both. It can also contain `ice_table_cells` and a
`drawing` as described above, for example to ask for the structure that belongs to the spectra.

```json
{
    "mode": "spectroscopy",
    "spectra": [{
        "type": "1H_NMR",
        "frequency_mhz": 400,
        "structure": "CCOC(=O)C",
        "peaks": [
            {"peak_id": "p1", "position": 4.12, "multiplicity": "q", "j_hz": 7.1, "integration": 2, "atoms": [2]},
            {"peak_id": "p2", "position": 2.04, "multiplicity": "s", "integration": 3, "atoms": [6]}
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

Students can see the ids of peaks, cells and points in the source of the page. So use neutral ones such as `p1` and `p2`, not
the name of the group or anything else that gives the answer away.

For NMR peaks, every atom counts by itself, so part of the atoms gets part of the marks. The atoms of an IR or MS peak,
such as the two ends of a bond, only count together. Students choose atoms in the structure or type them, as in `C2,
C3`.

**Import:** paste a JCAMP-DX file on the editing form. The spectrum is added to the definition with the highest peaks,
up to 20, or with the peak table of the file. Then add the structure and the atoms.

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

The right values are calculated for 25 °C without activity coefficients. A point with a right volume and a wrong value,
or the other way round, gets half marks.

## Complexes and crystal fields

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

The right ligands in another arrangement get half marks, and so does the mirror image unless *Check stereochemistry* is
off. Turn it off when a question asks for a chiral complex without saying which mirror image. The point group is that of
the drawn arrangement, with ligands as points and chelates as flat bridges.

| Property of `crystal_field` | Meaning |
| --- | --- |
| `name` | Text above the diagram; the ion by default |
| `metal`, `oxidation_state` | A transition metal of groups 3 to 12 (lutetium stands for group 3 in period 6), and a whole number |
| `geometry` | `octahedral`, `tetrahedral`, `square_planar`, `square_pyramidal` or `trigonal_bipyramidal` |
| `spin_state` | `high` or `low`; needed if they differ |
| `ask` | Weights of `diagram` (1 by default), `spin`, `unpaired`, `cfse` (stabilisation energy in units of the splitting, without pairing energy, with either sign; octahedral and tetrahedral only) and `moment` (from the spin alone, in Bohr magnetons) |
| `feedback` | As for cells |

Levels that are right but break Hund's rule get half marks. With *Check answers against earlier ones*, answers that fit
the student's own wrong diagram or isomer count as right.

## Kinetics and thermodynamics

A task with the mode `kinetics` has at least one of `profile`, `rate_law`, `arrhenius`, `gas_path`, `phase_diagram` and
`ice_table_cells`. All answers are calculated from the data, and each part has `name`, `feedback`, `tolerance` and
`ask`, the weights of what students are asked for.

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

For rate laws, Arrhenius plots and changes of a gas, `tolerance` is in percent: by default that of the question, but at
least 5%. With *Check answers against earlier ones*, results that fit the student's own profile, orders or states count
as right.

## Typical mistakes

`misconceptions` is a list of up to 20 mistakes for a drawing or a step. An answer that is not fully right and matches
one shows its feedback and is counted under its code.

| Property | Meaning |
| --- | --- |
| `code` | Name in the statistics: letters, digits and underscores |
| `structure` | The wrong answer as SMILES or drawing. In `arrows` steps, a drawing with the wrong arrows. |
| `feedback` | Shown to students instead of the general feedback of the item |
