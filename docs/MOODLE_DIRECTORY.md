# Listing for the Moodle plugins directory

## Name

UniChem: chemistry question type

## Short summary

Chemistry question type for Moodle quizzes, 4.5 to 5.3: draw structures and reaction mechanisms, assign NMR, IR and mass spectra, balance equations, solve titration and kinetics problems with units. Marked automatically.

## Description

Chemistry teachers often leave the quiz as soon as a question needs a drawn molecule, a curved arrow or a number with a unit. What remains is multiple choice, or paper that somebody has to mark by hand.

UniChem covers these tasks from general to physical chemistry in a single question type. A question can combine several of them, for example a spectrum, a structure and a calculated value.

### Topics

Calculations and general chemistry

- ICE tables, pH and other results with units and, if you want, significant figures
- Equations to balance, including redox reactions in acidic and basic media
- Lewis structures with bond orders and formal charges

Organic chemistry and analysis

- Structures drawn by mouse, finger or keyboard, with stereochemistry
- Mechanisms with curved arrows, and syntheses in several steps
- Proton and carbon NMR, IR and mass spectra: assign peaks or work out the structure
- Titration curves of acids, bases and redox pairs

Inorganic and physical chemistry

- Coordination complexes, isomers, point groups and crystal field diagrams
- Energy profiles, rate laws and Arrhenius plots
- Changes of an ideal gas, and phase diagrams

### Equivalent answers count as equal

The way a molecule is turned on the page does not matter, nor where the double bonds of a benzene ring were drawn. A concentration may be entered in mM or mol/L. If an answer builds on an earlier mistake, many tasks can still give credit for the correct next step.

All parts are marked on the server, each with its own weight and feedback. Many right answers are calculated from the task, such as coefficients, titration curves and crystal field splitting. In the review, students can see their drawing beside the closest right one, with a list of differences, if the quiz allows it.

### Writing questions

1. In a question bank, create a question of the type Chemistry. It opens with a working example.
2. Choose one of 45 templates or a kind of task.
3. Fill in the form or draw the right structure. SMILES, MOL files (V2000) and spectra in JCAMP-DX format can be imported.
4. Check the preview with the right answers, then save.

Random variants can change the values, substances or structures for each student. Known mistakes can have their own feedback, and a report counts them for a quiz or a group.

### Recording of steps

An administrator can switch on Record steps. The plugin then stores how students arrive at an answer, and authorised teachers can replay it. It is off by default, students see a notice, and the recording never changes the mark. Clarify the rules of your institution before you use it.

### Permissions

The capability `qtype/unichem:replay` allows replaying recorded steps. Editing teachers and managers have it by default; in a quiz, the right to view quiz reports is needed too. The report of typical mistakes requires only the right to view quiz reports. Writing questions follows the question bank permissions.

### Where the data are

Everything is calculated on your own Moodle server, and no external service is involved. Attempts are stored by Moodle. Recorded steps are deleted after 180 days unless the site sets another period, and the Privacy API exports and deletes them for data requests under the GDPR.

### Installation

Upload the plugin under Site administration > Plugins > Install plugins. Tolerance, significant figures and recording are set under Plugins > Question types > Chemistry. There are no dependencies.

### Please note

- In the Moodle app, students can enter values, units and coefficients, but cannot draw. Ask them to use a browser for structures and diagrams.
- Drawing needs JavaScript.
- Lone pairs are not drawn. An arrow that starts at an atom stands for its lone pair.
- Lewis structures are entered as numbers in a table, for main group elements only.
- Two-dimensional NMR and MOL files in V3000 format cannot be read.

## Tags

chemistry, question type, molecule drawing, reaction mechanism, NMR, titration, stoichiometry, quiz

## Links

- Source code: https://github.com/Fliega/moodle-qtype_unichem
- Documentation: https://github.com/Fliega/moodle-qtype_unichem#readme
- Issue tracker: https://github.com/Fliega/moodle-qtype_unichem/issues
