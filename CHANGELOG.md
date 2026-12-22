# Changelog

All notable changes to this plugin are documented here.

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
