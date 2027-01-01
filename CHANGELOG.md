# Changelog

All notable changes to this plugin are documented here.

## 1.0.6

- Every template and stylesheet names its copyright holder and licence, as Moodle asks for. Nothing changes in use.

## 1.0.5

- Drawing area: with the mouse or a finger, more than 250 atoms could be drawn, although the server takes no more, so the whole
  answer did not count. Dragging stops at the limit now and says so, as the keyboard did already.
- Editing form: lists of numbers with a decimal comma, such as `0,5 1 2,5`, were read as other numbers. They stay what was typed.
- Editing form: a structure that took long to be read could appear in, and be written into, a drawing that was chosen in the
  meantime. A second click on *Import* added a spectrum twice.
- Editing form: a file or structure that could not be read led to a general error of Moodle if the reason quoted a sign such as
  `<`. The reason is shown now.
- Editing form: without a connection, a technical message such as "Failed to fetch" was shown. It is a plain text now.
- Moodle 4.5: after the question about replacing the task was closed with Escape or the cross, the list showed another kind of
  task than the one below it.
- Response history: an emptied answer was shown as "Saved: {$a}".
- Recorded steps: a server that did not reply stopped the recording until the page was left, and steps that the server refuses for
  good, such as those for a quiz that is hidden by now, held up all later ones. After the end of the session, a page in the
  background no longer sends anything until somebody looks at it, because this could end a new login in another tab.
- Import and restore: settings that the database cannot hold, such as a width of 300.5 or a switch with "yes" in a file that
  somebody has edited, ended with an error of the database. They are converted now.

## 1.0.4

- Editing form: after the session of an author had ended, the next preview, drawing or template led to the login page, and
  everything typed into the form was lost. The form now stays open with a message. It also stops waiting for a server that does
  not reply within a minute.
- Drawings that had not reached the server were lost when a student logged in again after the end of the session, because Moodle
  5.3 empties the storage of the tab at that moment. They come back now if nothing newer has been saved. After the clock of the computer was set back, the
  time of a copy says nothing: then a drawing that never arrived comes back even if something newer was saved on another device.
  The copies in the browser are deleted after submission in the same login, and with the next question with a drawing area that
  somebody opens there: those that have arrived, that are older than a day (up to two days if the clock was set back) or that
  belong to somebody else.
- The ligands to choose from for a complex are sorted by text. They were listed as the author had written them, often with the
  wrong ones at the end.
- The names of answer fields contain the ids of peaks and points. In the templates *IR bands of a hydroxy ketone* and
  *Phase diagram of water*, these ids named the group or the state, which could be read in the source of the page. The ids in
  the templates are neutral now. **Please check your own questions,** also those made from these templates: a new id is a new answer
  field, so change it only as long as nobody has answered the question.
- A question whose task cannot be read in a backup could not be opened after the restore. It gets an example task now, and the
  log of the restore names it. Numbers outside of the limits get their default.
- A drawing that a student had saved in one browser and then removed on another device came back when the first browser was used
  again. This no longer happens.
- Regrading after an author changed the order of species in an equation, or of atoms in a Lewis structure or a spectrum, compared
  the answers with the wrong key and could take marks away. Such a regrade is now refused with an explanation. Corrected values,
  tolerances and weights are regraded as before. In questions with random variants, every variant is compared. The
  result is kept in a cache, so that a course that starts a quiz together does not compare them for each student.
- A damaged JCAMP-DX file with numbers beyond all limits led to a general error of Moodle. It is now reported as not readable.
- Imported questions with impossible settings, such as a negative tolerance that made every answer wrong, are refused with a message
  that names the setting.
- Moodle 4.5: on narrow screens the table of a data set made the editing form wider than the screen, and its checkboxes stood outside
  of their cells. Definitions and structures in the form have letters of the same width there again.
- Editing form, table of a data set: more room between a field and the checkbox below it.

## 1.0.3

- Tables with input fields, such as the ICE table, no longer make the attempt page wider than the screen on phones.
- Questions with several drawing steps show all steps below each other. The steps were squeezed into a small area with a scroll
  bar of its own, so that parts of the drawing area and the next step were easy to miss.

## 1.0.2

- Security: numbers that are too large to calculate with no longer earn marks for results that follow from them, in gas paths and
  energy profiles.
- Security: the work for comparing drawn structures and arrows is limited for each answer as a whole, not only for each comparison.
  Very large, impossible structures in an answer cannot keep the server busy any more.
- Security: the replay of recorded steps needs little memory, however long the recorded answers are. Steps that make a field longer
  than any answer can be are shown as not readable.
- The limit for recorded steps also holds when several requests arrive at the same time.
- Downloads of the report of typical mistakes are logged like views.

## 1.0.1

- Labels for screen readers no longer use CSS classes that newer Moodle versions deprecate.

## 1.0.0

- The review compares answers with the key: wrong, missing and turned parts of structures and arrows are marked in two drawings and
  listed as text. Complexes and energy profiles are compared too, and other parts show the student's answer next to the right one.
- Support for the Moodle App. Drawing areas and diagrams need a web browser.
- The icon can be seen in dark mode.

## 0.11.0

- Visual editor for all kinds of tasks with forms, tables and drawings, undo, and problems shown while writing.
- Library of 45 templates with search. It replaces the buttons for examples.
- Preview of the task with its right answers on the editing form.
- The JSON of a task can still be edited.

## 0.10.0

- The steps in which students work on an answer can be recorded, if the site turns it on. Students see a notice.
- Replay of the recorded steps with a slider, a play button and a list, for users with the new capability `qtype/unichem:replay`.
- Report of typical mistakes for each quiz, by group and with download.
- Recorded steps are deleted after a time that the site can set. Privacy requests include them.

## 0.9.0

- Random variants: students get different values, substances or structures in the same question. Values are drawn from ranges,
  lists or sets that belong together, further values are calculated from them, and conditions keep out unsuitable combinations.
- Products of 19 common reactions can follow from a random starting material.
- Placeholders in the task, the question text, the feedback and the hints, with significant figures or decimal places.
- Authors look at 5 variants with their right answers before saving. All variants are checked when the question is saved.
- Examples with random values for all modes.
- Attempts keep their values when a corrected version of the question is graded again.

## 0.8.0

- Energy profiles: students place states and transition states with the mouse or by typing. Conditions such as "ts1 > ts2" check the
  order. Barriers, energy of reaction, rate-determining step and number of intermediates can be asked for too.
- Rate laws from initial rates or from concentrations at different times, with orders, rate constant, half-life and the plot
  that gives a line.
- Arrhenius plots with slope, intercept, activation energy and the rate constant at another temperature.
- Changes of an ideal gas in up to 8 steps, with states, kinds of change, work, heat, internal energy and efficiency.
- Phase diagrams with regions, points and transition temperatures.
- Right answers are calculated from the data, and answers that follow from the student's own values can count.
- Units can start with a 1, as in 0.0035 1/s.

## 0.7.0

- Complexes: students build linear, trigonal planar, tetrahedral, square planar, trigonal bipyramidal, square pyramidal and
  octahedral complexes from a list of ligands, also with chelates of two or three donor atoms. They can choose the geometry.
- It does not matter how a complex is turned. Other isomers and mirror images are recognised and get half marks.
- Questions about the isomer, the number of stereoisomers, chirality and the point group. The right answers are calculated.
- Crystal field diagrams for five geometries, with spin state, unpaired electrons, stabilisation energy and magnetic moment.
  Answers that follow from the student's own diagram can count.

## 0.6.0

- Spectra: students assign the peaks of 1H NMR, 13C NMR, IR and mass spectra to numbered atoms, with the mouse, by keyboard or
  by typing. Atoms that are equivalent by symmetry count as the same. Spectra can be zoomed.
- Spectra can be combined with a structure to draw and with calculated results.
- Authors import spectra from JCAMP-DX files, including compressed ones. Peaks are found automatically.
- Titration curves of acids, bases and redox pairs are calculated. Students read off or work out equivalence points,
  half-equivalence points and values at given volumes.

## 0.5.0

- Mechanisms with curved arrows for electron pairs and single electrons, drawn with mouse, touch or keyboard. Arrows are
  compared whatever the position and numbering of the atoms, and impossible ones are pointed out.
- Syntheses and mechanisms in up to 10 steps, with reagents. Errors can be carried forward through 19 common reactions.
- Resonance structures of the right structure can get full marks without being listed.
- Typical mistakes with their own feedback, which also appear in the quiz statistics.

## 0.4.0

- Structures to draw with mouse, touch or keyboard: chains, rings, wedges, charges and any element. Every step is announced
  to screen readers.
- Drawings are compared with the right structure, including stereocentres and double bond geometry. The right bonds with
  other stereochemistry get half marks.
- Atoms with too many bonds can be marked while students draw.
- Drawings that never reached the server come back after a reload in the same browser tab.
- Authors draw the right structure on the editing form, or import SMILES and MOL files (V2000). Drawings can start with a
  given structure.

## 0.3.0

- Equations to balance, also redox equations in acidic and basic media. The right coefficients are calculated.
- Lewis structures: valence electrons, bond orders, nonbonding electrons and formal charges, with resonance structures.
- Formal charges can be checked against the student's own structure.
- A question can combine an equation, a Lewis structure, and tables with calculated results.

## 0.2.0

- Molecules are read from SMILES and MOL files (V2000) and compared, including stereocentres, double bond geometry and
  aromatic rings. Question types that use this follow in later versions.

## 0.1.0

First development version.

- ICE tables and calculated results, filled in with numbers and units. Works without JavaScript.
- Units are converted, including prefixes, powers and compound units such as kJ/mol, J/(mol K) and mol L-1.
- Significant figures can count; for pH and other logarithms the decimal places are checked.
- Tolerance in percent for the question or as an absolute value for a cell, and an optional deduction for wrong answers.
- Feedback for each cell and the right answers on review, following the review options of the quiz.
- Moodle XML import and export, backup and restore.
