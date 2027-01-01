# Test plan

Tester: ______  Date: ______  Version: ______  Moodle: ______  Database: ______  Browser: ______

## Setup

- Moodle 4.5 to 5.3 with PHP 8.1 or later, PostgreSQL or MariaDB, on a site that is only for testing
- The plugin in `question/type/unichem` (from Moodle 5.1 on `public/question/type/unichem`), installed under *Site
  administration > Notifications*
- *Site administration > Development > Debugging* on DEVELOPER, and `composer install` in the folder of Moodle. The
  script below needs both.
- Chrome or Firefox, and a phone or the phone view of the browser with 390 pixels width

From the folder of Moodle (below `public` from Moodle 5.1 on):

```bash
php question/type/unichem/tests/real/seed.php --students=300 --password=choose-one
```

The script takes about two and a half minutes and prints the addresses of the quizzes and the names of the people. Delete the course
afterwards to remove everything except the people.

## Test data

| Data | Content |
|---|---|
| Course | "Trial A & B: p<0.05 (chemistry)", six separate groups, among them `Lab "B" & <i>co</i>` |
| Students | 300, names such as `<b>Ann</b>`, D'Arcy, 李 and Мария; every fiftieth is in no group |
| `...teacher` | teacher, sees all groups |
| `...tutor` | non-editing teacher, only in `Lab "B" & <i>co</i>` |
| `...nogroup` | non-editing teacher without a group |
| Quiz "Chemistry: all templates" | 45 questions, one for each template, deferred feedback, one finished attempt per student |
| Quiz "Chemistry: several tries" | the same questions, "Interactive with multiple tries", two hints, penalty 1/3 |
| Answers | for each question about 40 % right, 30 % partly right, 20 % wrong, 10 % empty |

| Question | What is special |
|---|---|
| 1 Weak acid | ICE table, significant figures count, errors carried forward |
| 4 Dilution | deduction of 0.25 for a wrong answer |
| 5 Buffer | one significant figure more or less is accepted |
| 14 Stereocentre | structure of (R)-butan-2-ol |
| 23 Nitrile synthesis | several drawings, nothing is carried forward |
| 2, 15, 22, 30, 37, 40 | random variants |

## Automatic tests

| What | Command | Passed when |
|---|---|---|
| Unit tests | `vendor/bin/phpunit --testsuite qtype_unichem_testsuite` | no failures, no deprecations |
| One test | `vendor/bin/phpunit --filter test_regrade_when_the_author_changed_the_task` | no failures |
| Browser tests | `php admin/tool/behat/cli/run.php --tags=@qtype_unichem` | all scenarios pass |
| JavaScript tests, in the folder of the plugin, Node.js 22.15 or later | `node --test 'tests/js/*.test.mjs'` | `fail 0` |
| Style | `moodle-plugin-ci phpcs --max-warnings 0 question/type/unichem` | no output |
| JavaScript and styles | `npx grunt amd stylelint` in the plugin | no changes in `amd/build` |

Cases marked (automatic) are also covered by a unit, JavaScript or browser test. Try them by hand after changes to the page.

## Short round

- [ ] TP-01 Preview question 8 "Combustion". Fill in 1, 5, 3 and 4 and submit: right. (automatic)
- [ ] TP-02 The same with 2, 10, 6 and 8, a multiple of the equation: 0.8, and the feedback asks for the smallest
  whole numbers.
- [ ] TP-03 Preview question 14 and draw (R)-butan-2-ol with the mouse. The review calls it right. (automatic)
- [ ] TP-04 Press Tab until the drawing area has the focus and draw two atoms with the keys listed under *Keyboard*.
  (automatic)
- [ ] TP-05 Open question 1 for editing. The task has no problems, *Preview* shows the table with the right values.
- [ ] TP-06 Choose *Templates*, search for "dilution" and take it. The task changes, *Undo* brings the old one back.
  (automatic)
- [ ] TP-07 Preview question 26 "Infrared" and assign a band by choosing it and clicking the bond. (automatic)
- [ ] TP-08 Preview question 33 "Octahedral complex" and place ligands in the picture. The fields follow. (automatic)
- [ ] TP-09 Open the report *Typical mistakes* of "Chemistry: all templates" and download it as a spreadsheet.
- [ ] TP-10 Export a question as Moodle XML, import it, and preview the copy.
- [ ] TP-11 Open an attempt with a width of 390 pixels. Text and tables stay inside the page.
- [ ] TP-12 Look at the browser console on an attempt, a review and the form. No errors of the plugin.

## Numbers and units, as a student

- [ ] TP-20 Question 4: `10.4 mL`, `10.40 mL`, `0.0104 L` and `1.04e1 mL` are right. `10.4`, `10.4 g` and `104 mL` are not.
- [ ] TP-21 Question 4: `10,4 mL` with a decimal comma is right. A number such as `1,000` is refused as unclear.
- [ ] TP-22 Question 1: enter `0.0020 M` for the change of the acid and continue with it consistently. Later rows are
  marked with the own value. (automatic)
- [ ] TP-23 Question 1: enter `0.248` as `0.2482300`. The value is right, the significant figures are not: 0.98 for the
  question.
- [ ] TP-24 Question 5: `5.06`, `5.1` and `5.060` get full marks.
- [ ] TP-25 Enter `abc`, `1e999`, a text of 5,000 characters and only blanks. Each is marked as wrong or missing, the page
  stays usable.
- [ ] TP-26 Leave everything empty and finish. "Not answered", no marks, the review opens.
- [ ] TP-27 Save `2,68` as the pH of question 1, empty the field, save again, and show the response history in the preview. The
  emptied answer has an entry of its own, without `{$a}`. (automatic)

## Structures and mechanisms, as a student

- [ ] TP-30 Question 14: draw the mirror image. Half marks, and the review names the stereocentre.
- [ ] TP-31 Question 14: draw the same molecule turned, mirrored on the page with the wedge swapped, and with the chain
  started at the other end. All are right.
- [ ] TP-32 Question 17 "Amino acid": stereochemistry does not count here.
- [ ] TP-33 Use each tool once: bonds, wedge and dash, the three rings, all elements, plus and minus, move, erase. *Undo*
  and *Redo* go through all steps. (partly automatic)
- [ ] TP-34 Give a carbon atom five bonds. A warning appears at the atom.
- [ ] TP-35 Question 21 "Substitution": draw the arrow from the wrong atom. The arrow is marked, the product still counts.
- [ ] TP-36 Question 23: draw a wrong first product and the matching second one. The second step gets no marks, because
  nothing is carried forward.
- [ ] TP-38 Question 14: draw with the mouse, without using the keyboard, until the message about 250 atoms appears. Dragging adds
  nothing more, and *Undo* still works. (automatic)
- [ ] TP-39 Put question 14 twice on one page and draw in both. Each keeps its own drawing and its own *Undo*. (automatic)
- [ ] TP-37 Draw on a tablet with a finger. Drag from an atom to make a bond, tap an atom to change its element.

## Spectra, complexes and kinetics, as a student

- [ ] TP-40 Question 26 "Infrared", peak at 3400: enter `C5, O6`, `o6 c5` and `5 6`. All mean the same bond.
- [ ] TP-45 Questions 26 "Infrared" and 45 "Water": look for `name="` in the source of the attempt page. The names of the
  fields contain `p1`, `p2` and so on, and no group and no state such as `oh` or `steam`. (automatic)
- [ ] TP-46 Question 34 "Cisplatin": add the ligands OH2 and Br^- at the end of the list and preview it. The choices are
  sorted by text. (automatic)
- [ ] TP-41 Question 29 "Titration": choose the point in the table, then click the curve. Both fields are filled.
- [ ] TP-42 Question 34 "Cisplatin": put the two chlorides opposite each other. The complex is wrong, the number of
  isomers still counts: 0.75. Put the right complex turned by 90 degrees: right.
- [ ] TP-43 Question 38 "Energy profile": move a point with the mouse and with the arrow keys. (automatic)
- [ ] TP-44 Question 40 "Random rate": the order, the plot and the rate constant are marked one by one.

## Several tries, drafts and failures

- [ ] TP-50 Quiz "several tries": answer wrongly, *Check*, read the hint, *Try again*. The answer is still there. Right at
  the second try gives 0.67.
- [ ] TP-51 Draw something, reload without saving. The drawing is back, with a message. (automatic)
- [ ] TP-52 Draw something, end the session (delete the cookie of the site), press *Next page*, log in again and open the
  attempt. The drawing is back.
- [ ] TP-53 The same, but another student logs in at this browser and opens a question with a drawing area. Nothing of the
  first one can be seen. Under *Application > Storage* of the developer tools, no drawing of the first one is left.
- [ ] TP-54 Open the attempt in two tabs, save another drawing in the second one and reload the first. The saved drawing
  is shown.
- [ ] TP-55 Switch the network off while answering, go on for two minutes and switch it on again. The quiz saves the
  answers.
- [ ] TP-56 Draw a molecule on a computer and press *Next page*. Open the attempt on a phone, press *Start again* and
  press *Next page*. Open the page on the computer again: the drawing area is still empty, no message. The same if
  nobody presses *Next page*, but waits until the quiz has saved the answers by itself. (automatic)
- [ ] TP-57 Submit a quiz whose review is switched off. Under *Application > Storage* of the developer tools, no copy of the
  answers is left. If the session ends before the submission, the copies go when such a question is opened again. (partly
  automatic)
- [ ] TP-58 Draw a molecule, close the browser at once, without sending, and log in again in the same browser: the
  drawing is back. It is the same with a clock of the computer that is three hours fast or slow all the time, and if it
  is set back by three hours before the browser is opened again. If it is put forward by more than a day, nothing comes
  back and no copy is left. (partly automatic)
- [ ] TP-59 Quiz with a time limit of 45 seconds. Let the database refuse the grade, for example with a trigger on
  `quiz_grades` that raises an error. Draw a molecule and wait until the time is up: the submission ends with an error,
  the attempt is still open, and the server has no answer. Remove the trigger, give the student more time with an
  override and open the attempt again: the answer is back, with a message. Submit it: it is on the server, no copy is
  left. (partly automatic)

## Authoring, as a teacher

- [ ] TP-60 Open and save each of the 45 questions without a change. The XML export is the same as before, except for
  the way line ends and special characters are written.
- [ ] TP-61 Delete the cookie of the site while the form is open and press *Preview*. The form stays with a message, all
  texts are still there. Log in again in a second tab. (automatic)
- [ ] TP-62 Stop the web server and press *Preview*. A message appears. Start it and press again: the preview comes.
  With a server that accepts the request but never answers, the message comes after one minute.
- [ ] TP-63 Import the same question with `<numerictolerance>-5</numerictolerance>`. The import names the setting and does
  not accept it. (automatic)
- [ ] TP-64 Import a JCAMP-DX file with `##LASTX=1E999`. The form says that the spectrum cannot be read. (automatic)
- [ ] TP-65 Define a cell without `expected` and one with a unit that does not exist. Both problems are named, the
  question cannot be saved. (automatic)
- [ ] TP-66 Import a question whose definition has 100,000 nested brackets. It is refused at once.
- [ ] TP-67 Open the form as `...tutor`. Refused.
- [ ] TP-69 Moodle 4.5, width of 390 pixels: open the form of question 1 (ICE table). The form does not scroll sideways, only the
  table does, and each checkbox stands next to its text.
- [ ] TP-86 Arrhenius plot: write the rate constants as `0,5 1,25 3`, `0.5, 1.25, 3` and `1, 2, 5`. After saving, the form shows
  exactly these numbers. `1,500 2` is reported as a problem, because it can mean two numbers. (automatic)
- [ ] TP-87 Choose another kind of task and close the question with *Cancel*, Escape and the cross. The list shows the old kind
  again, and the task is the same. (automatic)
- [ ] TP-88 Mechanism with a SMILES of a large molecule in step 1 and a drawing in step 2: with a slow connection, choose step 1
  and at once step 2. The drawing of step 2 stays. (automatic)
- [ ] TP-89 Import a JCAMP-DX file with `##DATA TYPE= UV <220 nm`. The message names the type as it stands in the file. Click
  *Import* twice for a file that can be read: the spectrum is added once. (automatic)

## Reports, regrading and copies, as a teacher

- [ ] TP-70 Open Grades, Responses, Statistics and *Typical mistakes*. Names such as `<b>Ann</b>` appear as text.
- [ ] TP-71 As `...tutor`, *Typical mistakes* counts only the own group. As `...nogroup` it shows none.
- [ ] TP-72 Regrade both quizzes without a change. No mark differs.
- [ ] TP-73 Change the right value of a cell in question 1, save and regrade. Only marks of this question change.
- [ ] TP-74 Change the order of two species in question 8 and regrade. The regrade is refused with an explanation, the
  marks stay. (automatic)
- [ ] TP-75 Switch *Recording* on, answer question 14, and open *Recorded steps of this answer* in the review as the
  teacher. The slider goes through the drawing. As a student the link is missing and the address is refused. (automatic)
- [ ] TP-76 Duplicate the quiz, back up the course with users and restore it twice. Attempts, marks and answers are the
  same. (partly automatic)
- [ ] TP-90 With *Recording* on, draw in question 14, log out in a second tab, leave the first one in the background for a few
  minutes, and log in again in the second one. The new login stays. The first tab sends its steps when it is opened again.
  (automatic)
- [ ] TP-91 With *Recording* on, let the server accept requests without a reply for some minutes. The replay is complete
  afterwards. (automatic)
- [ ] TP-92 With *Recording* on, answer in two quizzes in one tab and hide the first quiz before its steps are sent. The steps of
  the second one arrive. (partly automatic)
- [ ] TP-93 Import a file with `<canvaswidth>300.5</canvaswidth>` and `<enforcestereo>no</enforcestereo>`, and restore a course
  with such a file. Both work: the width is 301, stereochemistry does not count. (automatic)
- [ ] TP-94 Export and import labels such as `p<0.05`, `A & B` and `<b>Ann</b>`. They are the same afterwards. (automatic)
- [ ] TP-85 Unpack a course backup, cut the text in `<definition>` of one question in `questions.xml` in the middle, set
  `<numerictolerance>` of another one to -5, pack it again and restore it. The first question shows the example task and can
  be edited, the second one has a tolerance of 2 %. The log of the restore names both. (automatic)
- [ ] TP-77 Reset the course with "Remove all quiz attempts". No attempts are left, the questions work.
- [ ] TP-78 Export and delete the data of one student under *Data requests*. The answers and recorded steps are in the
  export. Afterwards the attempts of this student are gone.
- [ ] TP-79 Question with random variants: add one more set of values and regrade, no mark changes. Write the SMILES of one
  substance from the other end, so that its atoms get other numbers, and regrade: refused, the marks stay. (automatic)
- [ ] TP-68 Moodle 5.3, quiz that opens in one hour, *Pre-create attempts* on, `quiz/precreateperiod` one day: a
  question with 100 random variants, made from the template of the phase diagram of water. Run the task *Pre-create
  attempts*, then change a text that all variants show, and let the quiz open. 30 students start in the same second: all
  of them get the new version, and the right answers have full marks. The starts take some seconds longer than with an
  unchanged question, because one request compares the variants and the others wait for it. (partly automatic)

## Refused access

- [ ] TP-80 Open the addresses of *Typical mistakes* and of a replay as a student of the course, as somebody outside the
  course and without a login. Nobody sees a report.
- [ ] TP-81 Call the web services of the form as a student. `nopermissions`. (automatic)
- [ ] TP-83 Send `[`, `null`, 70,000 brackets or a drawing with 5,000 atoms for each field of each kind of task. The page can still
  be shown and the attempt be finished, without marks. (automatic)
- [ ] TP-82 Send recorded steps for the attempt of somebody else. Nothing is stored. (automatic)

## Real test

300 students, 45 questions, 298 or more finished attempts per quiz.

1. Run the script. Open every report of both quizzes as teacher, tutor and the teacher without a group.
2. Answer the first quiz completely with the right answers. All 45 questions are marked as right.
3. Answer some pages with the keyboard only, on a tablet and in dark mode.
4. Install the previous release, make attempts, then update. Marks, texts and summaries of the attempts are the same.
5. Regrade everything. No mark may differ.
6. Compare structures with another program: write one molecule as SMILES in several ways, with and without a changed
   stereocentre, and check that only equal molecules are accepted.

| Measured with version 1.0.4 | Result | Limit |
|---|---|---|
| Review with 45 questions | 0.6 s, 124 database reads | 2 s |
| Editing form | 0.4 s, 173 database reads | 2 s |
| Responses report, 298 attempts on one page | 1.8 s | 5 s |
| *Typical mistakes*, first time after new attempts, 13,000 answers | 10.8 s | 30 s |
| *Typical mistakes*, afterwards | under 0.1 s | 2 s |
| 298 attempts with 45 answers each, submitted and graded | 67 s | 180 s |
| Regrade of 13,275 answers | 26 s, no mark changed | 120 s |
| 30 students start in the same second, question unchanged | 0.6 s for the slowest | 5 s |
| The same after a change of a question with 100 variants | 4.2 s for the slowest | 10 s |
| Comparison of 1,299 pairs of structures with an own program | no difference | no difference |

Moodle 5.3, PHP 8.3, PostgreSQL 18, December 2026, one computer for server, database and browser.

## Tracing a problem

- Answers are in the table `question_attempt_step_data`. Numbers have one name for each cell, such as `c_ph`; drawings
  are JSON in `answer` or `st_1`. The task and its key are in `qtype_unichem_options`.
- The summary in the review shows drawings as SMILES. Compare it with the right answer there.
- The console message "not a valid selector" on attempts comes from `theme/boost/aria.js` of Moodle and has no effect.
- "The versions have the same things in another order" at a regrade: somebody changed the order of species or atoms. Put
  the old order back in a new version of the question.
- *Typical mistakes* shows old numbers: use *Count again*, the result is kept in a cache.
- A report needs the version of the plugin, Moodle and the browser, the question as Moodle XML, the answer as text
  (*Response history* in the review), and the messages of the browser console.
