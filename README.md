# Chemistry (qtype_unichem)

![Moodle 4.5 to 5.3](https://img.shields.io/badge/Moodle-4.5%20to%205.3-f98012)
![PHP 8.1+](https://img.shields.io/badge/PHP-8.1%2B-777bb4)
![License GPL v3 or later](https://img.shields.io/badge/license-GPL%20v3%2B-blue)
[![Moodle Plugin CI](https://github.com/Fliega/moodle-qtype_unichem/actions/workflows/ci.yml/badge.svg)](https://github.com/Fliega/moodle-qtype_unichem/actions/workflows/ci.yml)

A Moodle question type for university chemistry. This early version covers structures, mechanisms, syntheses, ICE tables,
calculations with units, balancing equations and Lewis structures; see the roadmap for the other task types. Everything runs on
your Moodle server, without external services.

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
- **Typical mistakes:** authors name mistakes and give each its own feedback. The quiz statistics show how often they occur.
- **Unsent work:** a drawing that did not reach the server comes back after a reload in the same browser tab.
- **Partial marks:** every cell has a weight and its own feedback. Wrong answers can cost marks.
- **No answers in the page:** right values, tolerances and weights never reach the browser before the review.

## Definition

A question is described in JSON. New questions start with a working example.

| Property | Meaning |
| --- | --- |
| `mode` | `stoichiometry` for the parts below, `structure` for [structures to draw](#structures-to-draw), `mechanism` for [mechanisms and syntheses](#mechanisms-and-syntheses) |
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

The drawing area on the editing form changes the first structure or the starting drawing. It also imports SMILES and MOL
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

### Typical mistakes

`misconceptions` is a list of up to 20 mistakes for a drawing or a step. An answer that is not fully right and matches one
shows its feedback and is counted under its code.

| Property | Meaning |
| --- | --- |
| `code` | Name in the statistics: letters, digits and underscores |
| `structure` | The wrong answer as SMILES or drawing. In `arrows` steps, a drawing with the wrong arrows. |
| `feedback` | Shown to students instead of the general feedback of the item |

## How answers are read

- `2.1e-3`, `2.1 x 10^-3` and `2.1×10⁻³` are the same number.
- Coefficients can be whole numbers, fractions such as `1/2` or decimals such as `0.5`.
- Charges are read with the sign before or after the number: `+1`, `1+`, `-`.
- A decimal comma is accepted unless it could separate thousands: `0,25` is read, `1,000` is not.
- `J/mol K` is read as `J/(mol K)`.
- In a whole number such as `100`, the zeros at the end may or may not be significant. Both readings are accepted.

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

The plugin adds no capabilities and contacts no other server. One web service, for authors only, turns SMILES and MOL files
into drawings. Unsent drawings are kept in the session storage of the browser tab. Attempts are stored by the question
engine, which also exports and deletes them for privacy requests. When the site remembers question defaults, the settings
of the last new chemistry question are kept as user preferences, which the privacy provider exports.

## Limitations

- Apart from structures and arrows, questions are written as JSON; there is no visual editor yet.
- Drawing needs JavaScript. Double bonds in large rings are drawn as cis; import a MOL file for trans ones.
- MOL files of version V3000, allenes and square planar centres are not supported.
- Lewis structures are entered as numbers in tables, for main group elements only.
- Lone pairs are not drawn; an arrow from an atom takes its lone pair. A drawing holds up to 8 arrows.
- Stereocentres that a `transform` creates can have any configuration.
- Spectra, complexes and energy profiles are not available yet.

## Roadmap

- Spectra, coordination complexes and energy profiles
- Random variants
- Visual editor

## License

GNU GPL v3 or later. Copyright 2026 [Fliega](https://github.com/Fliega). Use at your own risk.
