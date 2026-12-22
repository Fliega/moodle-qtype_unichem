# Chemistry (qtype_unichem)

![Moodle 4.5 to 5.3](https://img.shields.io/badge/Moodle-4.5%20to%205.3-f98012)
![PHP 8.1+](https://img.shields.io/badge/PHP-8.1%2B-777bb4)
![License GPL v3 or later](https://img.shields.io/badge/license-GPL%20v3%2B-blue)
[![Moodle Plugin CI](https://github.com/Fliega/moodle-qtype_unichem/actions/workflows/ci.yml/badge.svg)](https://github.com/Fliega/moodle-qtype_unichem/actions/workflows/ci.yml)

A Moodle question type for university chemistry. This early version covers ICE tables and calculations with units; see
the roadmap for the other task types. Everything runs on your Moodle server, without external services.

## What it does

- **ICE tables and calculated results:** students fill in the cells of a table and single results such as a pH.
- **Units:** answers in any unit of the same kind are converted, for example mM, mol/L or mol dm-3 for M.
- **Significant figures:** a right value with the wrong number of figures gets 80% of the marks for its cell. For pH and
  other logarithms, the decimal places are checked.
- **Partial marks:** every cell has a weight and its own feedback. Wrong answers can cost marks.
- **No answers in the page:** right values, tolerances and weights never reach the browser before the review.

## Definition

A question is described in JSON. New questions start with a working example.

| Property | Meaning |
| --- | --- |
| `mode` | `stoichiometry` |
| `reaction_display` | Equation above the table. Write charges with a caret, as in `SO4^2-`. |
| `ice_table_cells` | List of up to 100 cells |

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

## How answers are read

- `2.1e-3`, `2.1 x 10^-3` and `2.1×10⁻³` are the same number.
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

The plugin adds no capabilities and no web services, and contacts no other server. Attempts are stored by the question
engine, which also exports and deletes them for privacy requests. When the site remembers question defaults, the settings
of the last new chemistry question are kept as user preferences, which the privacy provider exports.

## Limitations

- Questions are written as JSON; there is no visual editor yet.
- Drawing structures and mechanisms, spectra, complexes and energy profiles are not available yet.

## Roadmap

- Equation balancing and Lewis structures
- Drawing structures and reaction mechanisms
- Spectra, coordination complexes and energy profiles
- Random variants
- Visual editor

## License

GNU GPL v3 or later. Copyright 2026 [Fliega](https://github.com/Fliega). Use at your own risk.
