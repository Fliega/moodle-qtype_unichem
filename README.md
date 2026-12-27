# Chemistry question type for Moodle

A question type for university chemistry, from stoichiometry and drawn structures to spectra, complexes and kinetics.

[![CI](https://github.com/Fliega/moodle-qtype_unichem/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/Fliega/moodle-qtype_unichem/actions/workflows/ci.yml)
[![Release](https://img.shields.io/github/v/release/Fliega/moodle-qtype_unichem?include_prereleases&label=release)](https://github.com/Fliega/moodle-qtype_unichem/releases)
![Moodle 4.5 to 5.3](https://img.shields.io/badge/Moodle-4.5%20to%205.3-f98012)
[![License: GPL v3 or later](https://img.shields.io/badge/license-GPL--3.0--or--later-blue)](LICENSE)

[Features](#features) · [Compatibility](#compatibility) · [Installation](#installation) · [Authoring](docs/authoring.md)
· [Task definitions](docs/definitions.md) · [Changelog](CHANGELOG.md) · [Support](SUPPORT.md)

![Review with the student's structure next to the closest right one and a list of the differences](docs/screenshots/comparison.png)

## Overview

Chemistry exams ask for structures, mechanisms, spectra and calculations with units. This question type provides these
tasks in one editor and grades them on the server, with partial marks and feedback for each part.

Everything runs on the Moodle server, without external services. Right answers such as coefficients, titration curves
and crystal field diagrams are calculated from the task where possible. The plugin uses the question bank, quiz,
statistics, backup and privacy functions of Moodle.

## Features

### Calculations and equations

- **ICE tables and calculated results:** cells of a table and single results such as a pH
- **Units:** answers in any unit of the same kind are converted, for example mM, mol/L or mol dm-3 for M
- **Significant figures**, if checked: a right value with the wrong number of figures gets 80% of the marks for its
  cell. For pH and other logarithms, the decimal places are checked.
- **Equations:** students enter the coefficients. In acidic or basic media they also decide where water, H+ or OH- goes.
- **Lewis structures:** valence electrons, bond orders, nonbonding electrons and formal charges

### Structures, mechanisms and spectra

- **Structures** drawn with the mouse, a finger or the keyboard. The orientation and the placement of double bonds in a
  benzene ring do not matter, and stereochemistry can count.
- **Mechanisms and syntheses** with curved arrows, products and intermediates in several steps. A step can count as
  right if it follows from a wrong structure in the step before.
- **Spectra:** peaks of NMR, IR and mass spectra are assigned to atoms, or the structure is found from them. Authors can
  import JCAMP-DX files.
- **Titration curves** of acids, bases and redox pairs, shown or worked out

### Inorganic and physical chemistry

- **Complexes** with isomers, chirality, number of stereoisomers and point group
- **Crystal field diagrams** with spin state, unpaired electrons, stabilisation energy and magnetic moment
- **Energy profiles** with states, transition states and barriers. The order of the energies can count on its own.
- **Rate laws and Arrhenius plots** with orders, rate constant, half-life and activation energy
- **Changes of a gas and phase diagrams** with states, work, heat, efficiency, regions and transition temperatures

### Authoring, review and analysis

- Visual editor with forms, tables, drawings, 45 templates, undo and a preview with the right answers
- Random variants with different values, substances or structures
- Typical mistakes with their own feedback, counted in the quiz statistics and in a report for each quiz or group
- Comparison of the student's answer with the closest right one in the review
- Weight and feedback for every cell, and an optional deduction for wrong answers
- Unsent drawings come back after a reload, a lost connection or a new login in the same browser
- Optional recording and replay of the steps of a student's work

## Screenshots

**Visual editor with the task, its problems and a preview**

<img src="docs/screenshots/studio.png" width="600" alt="Editor with the task, its problems and a preview">

## Compatibility

| | |
| --- | --- |
| Component | `qtype_unichem` |
| Install path | `question/type/unichem` |
| Moodle | 4.5 LTS to 5.3 LTS |
| PHP | 8.1 or later, as required by the Moodle release |
| Databases | PostgreSQL and MariaDB (tested) |
| Release | 1.0.4 (stable) |
| Dependencies | None |

In the Moodle App, values, units, choices and coefficients can be entered. Drawing areas and diagrams are replaced with
a hint to open the question in a web browser, and what was drawn there is kept. For quizzes with structures or diagrams,
students should be told to use a browser.

## Quality

| What | How much, version 1.0.4 |
| --- | --- |
| Unit tests | 510 tests with 7,753 checks, on Moodle 4.5 (PostgreSQL) and 5.3 (PostgreSQL, MariaDB) |
| Browser tests | 32 scenarios with 629 steps in Chrome on Moodle 5.3, among them keyboard and accessibility checks |
| Marks compared | 1,299 pairs of structures and 374 numbers, units and equations compared with an own calculation: no wrong mark |
| Trial with realistic data | 300 students, 45 questions from all templates, two quizzes with 298 attempts each: marks, reports, backup and two restores, copy, course reset and deletion of personal data |
| Update | Update from 1.0.3 with these attempts: marks and texts compared before and after, and 26,550 answers regraded, no mark changed |
| Outages | Slow, hanging and refusing server and an ended session, on attempts and on the editing form |
| Security | Pages, reports and web services called as teacher, tutor of one group, teacher without a group, student and visitor; 1,530 broken, invented and very long answers |

Not tested: Safari, real phones and tablets (only their emulation in Chrome), screen readers, Moodle on Windows servers,
and 300 students at the same moment. The figures do not replace a trial on your own site. The [test
plan](https://github.com/Fliega/moodle-qtype_unichem/blob/main/docs/TEST_PLAN.md) describes all cases, the test data
and the measured times.

## Installation

1. Download the ZIP file from the [releases page](https://github.com/Fliega/moodle-qtype_unichem/releases) and upload it
   under *Site administration > Plugins > Install plugins*. Alternatively, copy the plugin to `question/type/unichem`
   (`public/question/type/unichem` in Moodle 5.1 and later).
2. Open *Site administration > Notifications* and complete the installation.
3. In a question bank, create a question of the type *Chemistry*. It starts with a working example.

To uninstall, delete all chemistry questions, then uninstall the plugin under *Site administration > Plugins > Plugins
overview*.

## Configuration

*Site administration > Plugins > Question types > Chemistry*

| Setting | Default | Purpose |
| --- | --- | --- |
| Tolerance (%) | 2 | Tolerance of new questions, in percent of the right value |
| Check significant figures | No | Whether new questions check significant figures |
| Record steps | No | Records the steps of students in quizzes and other activities; students see a notice |
| Keep recorded steps | 180 days | Older steps are deleted every night. With 0, they are kept as long as the attempt exists. |

Privacy rules of the institution should be checked before *Record steps* is turned on.

Each question also has the settings *Accepted difference in significant figures* (0), *Deduction for wrong answers* (0),
*Check answers against earlier ones* (yes), *Check stereochemistry* (yes) and *Atoms with too many bonds* (named in the
result only).

## Documentation

| Guide | Content |
| --- | --- |
| [Authoring questions](docs/authoring.md) | Visual editor and random variants |
| [Task definitions](docs/definitions.md) | JSON format, properties, limits and partial marks of each kind of task |
| [Answers, review and reports](docs/review-and-reports.md) | Accepted notation, equivalent answers, marks in the review, report of typical mistakes |
| [Recorded steps](docs/recorded-steps.md) | Recording, replay and retention |

## Capabilities

| Capability | Default roles | Purpose |
| --- | --- | --- |
| `qtype/unichem:replay` | Editing teacher, manager | Replay the recorded steps of students, in quizzes together with `mod/quiz:viewreports` |

The report of typical mistakes needs `mod/quiz:viewreports`. Authors need the right to add or edit questions.

## Web services

The question itself and its editing form use these functions. They are available to AJAX requests of the site.

| Function | Purpose |
| --- | --- |
| `qtype_unichem_read_structure` | Turn SMILES and MOL files into drawings, for authors |
| `qtype_unichem_read_spectrum` | Read JCAMP-DX files, for authors |
| `qtype_unichem_check_definition` | Find problems of a task, for authors |
| `qtype_unichem_read_template` | Read a template, for authors |
| `qtype_unichem_record_steps` | Store the steps of the user's own attempts if recording is on |

## Security and privacy

- The plugin contacts no other server.
- Right values, tolerances and weights do not reach the browser before the review.
- Attempts are stored by the question engine, which also exports and deletes them for privacy requests.
- The privacy provider exports and deletes recorded steps. Looking at a replay or at the report, or downloading the
  report, is logged. Recorded steps are reported by the browser of the student; they are no proof and never influence
  the mark.
- Imported files are not stored; only the reduced curve and the peaks are.
- The browser keeps a copy of each drawing, in the session storage of the tab and in IndexedDB, in case it cannot be
  sent. A copy is deleted as soon as the quiz has saved the answer automatically, after the quiz was submitted in the
  same login, and whenever a question with a drawing area is opened: copies of answers that have arrived there, copies of
  finished attempts, copies older than one day (up to two days if the clock of the computer was set back), and copies of other users. If no such question is opened again in this browser, a
  copy stays until its data is cleared. On shared computers, let students use guest or exam accounts that are cleaned
  after use.
- When the site remembers question defaults, the settings of the last new chemistry question are kept as user
  preferences, which the privacy provider exports.

## Backup and restore

Questions are part of course backups and of Moodle XML. Recorded steps are not included in course backups.
A question whose task is damaged in the backup file gets an example task, and the log of the restore names the question.

## Accessibility

Structures, arrows and spectra can be worked on with the keyboard, and the steps of a drawing are announced to screen
readers. The keys are listed below each drawing area and in the [task
definitions](docs/definitions.md#structures-to-draw).

## Known limitations

- The Moodle App cannot show drawing areas and diagrams.
- Random variants cannot move the places of a drawing; use SMILES for structures that differ.
- On phones, the drawing area is scaled to the width of the screen, and atoms are close to each other. A tablet or a computer is
  better for drawing.
- Drawing needs JavaScript. Double bonds in large rings are drawn as cis; import a MOL file for trans ones.
- Drawings made in a page that is outdated, because the attempt was continued elsewhere, are not saved by Moodle and may be lost.
- If the server takes more than 30 seconds to answer an automatic save, a drawing changed in the meantime may not come back
  after a lost connection. The same can happen if the clock of the computer is put forward before the page is opened again.
- After the clock of the computer was set back, an older drawing that never arrived can replace something newer that was saved
  on another device. The question says that it has restored a drawing.
- MOL files of version V3000, allenes and square planar centres are not supported.
- Lewis structures are entered as numbers in tables, for main group elements only.
- Lone pairs are not drawn; an arrow from an atom takes its lone pair. A drawing holds up to 8 arrows.
- Stereocentres that a `transform` creates can have any configuration.
- JCAMP-DX: one-dimensional 1H, 13C, IR and mass spectra. FIDs and two-dimensional spectra are not supported.
- Redox titrations assume half reactions with equal numbers of oxidised and reduced particles, at constant pH.
- Complexes have one metal and up to six positions. Chelates with more than three donor atoms are not supported, and
  there are no intermediate spin states. The picture of a complex needs JavaScript; the fields work without it.
- Rate laws have the form k[A]^a[B]^b. Gases are ideal. Phase diagrams have one solid phase, and their lines are
  approximations.

## Roadmap

- Drawing in the Moodle App
- Lone pairs in drawings

## Support and contributing

- Questions, bug reports and feature requests: [SUPPORT.md](SUPPORT.md)
- Security problems: [SECURITY.md](SECURITY.md)
- Development and pull requests: [CONTRIBUTING.md](CONTRIBUTING.md)
- Version history: [CHANGELOG.md](CHANGELOG.md)
- Notes on upgrades for administrators and developers: [UPGRADING.md](UPGRADING.md)

## License

Copyright 2026 [Fliega](https://github.com/Fliega). Licensed under the [GNU General Public License v3 or
later](LICENSE). Provided without warranty; use at your own risk.
