# UniChem: reference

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

## Compatibility

| | |
| --- | --- |
| Component | `qtype_unichem` |
| Install path | `question/type/unichem` |
| Moodle | 4.5 LTS to 5.3 LTS |
| PHP | 8.1 or later, as required by the Moodle release |
| Databases | PostgreSQL and MariaDB (tested) |
| Release | 1.0.6 (stable) |
| Dependencies | None |

In the Moodle App, values, units, choices and coefficients can be entered. Drawing areas and diagrams are replaced with
a hint to open the question in a web browser, and what was drawn there is kept. For quizzes with structures or diagrams,
students should be told to use a browser.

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
definitions](definitions.md#structures-to-draw).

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
