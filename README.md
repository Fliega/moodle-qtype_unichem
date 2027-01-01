<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/hero-dark.svg"><img src="docs/images/hero-light.svg" width="100%" alt="Chemistry question type. A student was asked to draw aspirin. The acid group is one carbon too far along the ring, marked in red; the right place is marked in blue. The review says: right molecular formula, but the atoms are connected differently. No marks."></picture>

This is not aspirin. All 21 atoms are there, but the acid group sits one carbon too far, so the structure earns nothing. The
student still learns what went wrong: this question type for Moodle 4.5 to 5.3 compares the drawing with the closest right one
and marks each difference.

Other mistakes are smaller, and cost less:

| The student | Marks for this part |
|---|---|
| turns the molecule, or moves the double bonds around the ring | all |
| draws the right bonds, but the mirror image | half |
| balances an equation with 2, 4, 2 instead of 1, 2, 1 | 80% |
| has the right value with too many significant figures, if you check them | 80% |
| draws a possible Lewis structure when there is a better one | half |
| gets step 1 of a synthesis wrong, and step 2 right for that product | all of step 2 |

Weights, tolerances and stereochemistry are your choice.

<p align="center">
<a href="https://github.com/Fliega/moodle-qtype_unichem/releases"><img src="docs/images/button-download.svg" width="124" alt="Download"></a>
<a href="docs/definitions.md"><img src="docs/images/button-tasks.svg" width="150" alt="What it can ask"></a>
<a href="docs/review-and-reports.md"><img src="docs/images/button-review.svg" width="176" alt="What students see"></a>
</p>

<img src="docs/screenshots/comparison.png" alt="Review of an answer in Moodle: the structure of the student with two differences marked, next to the closest right structure">

The same review in Moodle. This student also drew NH in place of the oxygen.

<details>
<summary><b>From ICE tables to phase diagrams</b>: what a question can contain</summary>

<br>

| Area | Tasks |
|---|---|
| Calculations | ICE tables, results with units in any notation, balanced equations, Lewis structures |
| Organic chemistry | structures, curved arrows, syntheses in several steps |
| Spectra | peaks of NMR, IR and mass spectra assigned to atoms, JCAMP-DX import, titration curves |
| Complexes | isomers, chirality, point group, crystal field diagrams |
| Physical chemistry | energy profiles, rate laws, Arrhenius plots, changes of a gas, phase diagrams |

There are 45 templates, random variants, and a report of the mistakes that students made most often. Coefficients, titration
curves and crystal field diagrams are calculated from the task.

</details>

<details>
<summary><b>Before you use it in an exam</b>: no drawing in the Moodle App, and phones are small for it</summary>

<br>

- In the app, students can enter values and choices but not draw. Tell them to use a browser.
- On a phone the atoms are close to each other. A tablet or a computer is better.
- Lone pairs are not drawn. Allenes, square planar centres and V3000 files are not supported.
- Nothing is sent to another server, and right values do not reach the browser before the review.

All [limits](docs/reference.md#known-limitations), and the [recording of steps](docs/recorded-steps.md), which is off at first.

</details>

**Install:** upload the [ZIP](https://github.com/Fliega/moodle-qtype_unichem/releases) under *Site administration > Plugins >
Install plugins*. By hand, the folder is `question/type/unichem`, from Moodle 5.1 `public/question/type/unichem`. A new
question of the type *Chemistry* starts with a working example.

## Quality

<details>
<summary>1,299 pairs of structures compared with a separate calculation, no wrong mark. Not tried on Safari, real phones or with a screen reader.</summary>

<br>

| What | How much (version 1.0.5; rows marked * are from 1.0.4) |
|---|---|
| Unit tests | 531 tests with 8,059 checks, on Moodle 4.5 and 5.3, each on PostgreSQL and MariaDB |
| Browser tests | 34 scenarios with 675 steps in Chrome on Moodle 4.5 and 5.3, with keyboard and accessibility checks |
| JavaScript tests | 59 tests in Node.js 22, among them late answers, a silent server and an ended login |
| Marks compared * | 1,299 pairs of structures and 374 numbers, units and equations |
| Realistic trial * | 300 students, 45 questions from all templates, two quizzes with 298 attempts each: marks, reports, backup and two restores, copy, course reset, deletion of personal data |
| Update * | from 1.0.3 with these attempts; 26,550 answers regraded, no mark changed |
| Outages * | slow, hanging and refusing server and an ended session, on attempts and on the editing form |
| Security * | pages, reports and web services called as teacher, tutor of one group, teacher without a group, student and visitor; 1,530 broken, invented and very long answers |

Also not tested: tablets, Windows servers, and 300 students at the same moment. The
[test plan](docs/TEST_PLAN.md) has all cases, so you can repeat them on your own site.

</details>

---

[Authoring](docs/authoring.md) | [Reference](docs/reference.md) | [Changes](CHANGELOG.md) | [Help](SUPPORT.md) | [Security](SECURITY.md) | [Contribute](CONTRIBUTING.md) | [GPL v3 or later](LICENSE), by [Fliega](http://fliega.com), no warranty
