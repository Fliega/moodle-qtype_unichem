@qtype @qtype_unichem @javascript @accessibility
Feature: Draw structures
  In order to practise organic chemistry
  As a teacher
  I need structures that students draw with the mouse or the keyboard

  Background:
    Given the following "users" exist:
      | username |
      | teacher  |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user    | course | role           |
      | teacher | C1     | editingteacher |
    And the following "question categories" exist:
      | contextlevel | reference | name           |
      | Course       | C1        | Test questions |
    And the following "questions" exist:
      | questioncategory | qtype   | name    | template |
      | Test questions   | unichem | Butanol | butanol  |

  Scenario: Draw a structure with the keyboard, reload and submit it
    Given I am on the "Butanol" "core_question > preview" page logged in as "teacher"
    And the ".que.unichem .formulation" "css_element" should meet accessibility standards
    # Until something is saved, a reload of the preview starts another attempt.
    And I press "Save"
    # Clicking an empty area with the tool for single bonds adds the first carbon atom.
    When I click on ".uch-area" "css_element"
    Then I should see "Atom 1: C, hydrogen atoms: 4, charge: 0, bound to: nothing."
    And I type "1"
    And I should see "Atom 2: C, hydrogen atoms: 3, charge: 0, bound to: C1."
    And I type "1"
    And I type "1"
    And I should see "Atom 4: C, hydrogen atoms: 3, charge: 0, bound to: C3."
    And I press the left key
    And I should see "Bond from C3 to C4: Single bond."
    And I press the left key
    And I type "w"
    And I type "o"
    And I should see "Atom 5: O, hydrogen atoms: 1, charge: 0, bound to: C3."
    # The answer was never sent, so the reload has to bring it back.
    And I reload the page
    And I should see "They have been restored."
    And I should not see "The drawing area is empty."
    And I press "Submit and finish"
    And I should see "The mirror image of the right structure"
    And I should see "The right answers are:"
    And I should see "Your structure" in the ".uch-comparison" "css_element"
    And I should see "Other configuration, or none: C3" in the ".uch-comparison" "css_element"
    And the ".que.unichem" "css_element" should meet accessibility standards

  Scenario: Choose tools and undo steps
    Given I am on the "Butanol" "core_question > preview" page logged in as "teacher"
    When I click on "Benzene ring" "button"
    And I click on ".uch-area" "css_element"
    Then I should see "Atom 1: C, hydrogen atoms: 1, charge: 0, bound to: C2, C6."
    And I click on "Undo" "button"
    And I should see "The drawing area is empty."
    And I click on "Redo" "button"
    And I should see "Atom 1: C, hydrogen atoms: 1"
    And I click on "Start again" "button"
    And I should see "The drawing area is empty."

  Scenario: Draw the right structure on the editing form
    Given I am on the "Butanol" "core_question > edit" page logged in as "teacher"
    And the ".uch-keyeditor" "css_element" should meet accessibility standards
    When I set the field "SMILES, or contents of a MOL file (V2000) or a JCAMP-DX file with a spectrum" to "C("
    And I press "Import"
    Then I should see "The SMILES cannot be read."
    And I set the field "SMILES, or contents of a MOL file (V2000) or a JCAMP-DX file with a spectrum" to "CCN"
    And I press "Import"
    And I should not see "The SMILES cannot be read."
    And I set the field "Question name" to "New structure"
    And I press "id_submitbutton"
    And I am on the "New structure" "core_question > preview" page
    And I press "Submit and finish"
    And I should see "C2H7N"

  Scenario: Switch a new question to a structure
    Given I am on the "Butanol" "core_question > edit" page logged in as "teacher"
    When I press "Task as JSON"
    And I set the field "Task and key (JSON)" to "{\"mode\": \"stoichiometry\"}"
    And I press the tab key
    And I should see "Before you can save, please correct:"
    And I press "Templates"
    And I press "Molecule with a stereocentre"
    And I click on "Replace" "button" in the "Replace the task" "dialogue"
    Then I should see "Right answer"
    And I set the field "Question name" to "New structure"
    And I press "id_submitbutton"
    And I am on the "New structure" "core_question > preview" page
    And I should see "(R)-butan-2-ol"

  Scenario: A drawing that was not sent comes back after a new login, but not for somebody else
    Given the following "users" exist:
      | username |
      | student  |
      | other    |
    And the following "course enrolments" exist:
      | user    | course | role    |
      | student | C1     | student |
      | other   | C1     | student |
    And the following "activities" exist:
      | activity | name   | course | idnumber |
      | quiz     | Quiz 1 | C1     | quiz1    |
    And quiz "Quiz 1" contains the following questions:
      | question | page |
      | Butanol  | 1    |
    And I am on the "Quiz 1" "mod_quiz > View" page logged in as "student"
    And I press "Attempt quiz"
    And I click on ".uch-area" "css_element"
    And I type "1"
    And I should see "Atom 2: C, hydrogen atoms: 3, charge: 0, bound to: C1."
    When the session behind the chemistry page ends
    And I am on the "Quiz 1" "mod_quiz > View" page logged in as "student"
    And the browser tab forgets the chemistry page
    And I press "Continue your attempt"
    Then I should see "They have been restored."
    When the session behind the chemistry page ends
    And I am on the "Quiz 1" "mod_quiz > View" page logged in as "other"
    And I press "Attempt quiz"
    Then I should not see "They have been restored."
    # The first atom shows that the area was empty.
    And I click on ".uch-area" "css_element"
    And I should see "Atom 1: C, hydrogen atoms: 4, charge: 0, bound to: nothing."

  Scenario: A drawing that was not sent comes back after the clock of the computer was set back
    Given the following "users" exist:
      | username |
      | student  |
    And the following "course enrolments" exist:
      | user    | course | role    |
      | student | C1     | student |
    And the following "activities" exist:
      | activity | name   | course | idnumber |
      | quiz     | Quiz 1 | C1     | quiz1    |
    And quiz "Quiz 1" contains the following questions:
      | question | page |
      | Butanol  | 1    |
    And I am on the "Quiz 1" "mod_quiz > View" page logged in as "student"
    And I press "Attempt quiz"
    And I click on ".uch-area" "css_element"
    And I type "1"
    And I should see "Atom 2: C, hydrogen atoms: 3, charge: 0, bound to: C1."
    When I am on the "Quiz 1" "mod_quiz > View" page
    And the clock of the computer is set back by "3" hours on the chemistry page
    And I press "Continue your attempt"
    Then I should see "They have been restored."
    # Now it is sent, and the clock is set back again.
    When I press "Finish attempt ..."
    And the clock of the computer is set back by "3" hours on the chemistry page
    And "student" empties the chemistry answer on another device
    And I am on the "Quiz 1" "mod_quiz > View" page
    And I press "Continue your attempt"
    Then I should not see "They have been restored."
    And the browser should have no copies of chemistry answers

  Scenario: An answer that was changed on another device does not come back, and no copy is left after submission
    Given the following "users" exist:
      | username |
      | student  |
    And the following "course enrolments" exist:
      | user    | course | role    |
      | student | C1     | student |
    # The review does not show the attempt.
    And the following "activities" exist:
      | activity | name   | course | idnumber | attemptimmediately | attemptopen | attemptclosed |
      | quiz     | Quiz 1 | C1     | quiz1    | 0                  | 0           | 0             |
    And quiz "Quiz 1" contains the following questions:
      | question | page |
      | Butanol  | 1    |
    And I am on the "Quiz 1" "mod_quiz > View" page logged in as "student"
    And I press "Attempt quiz"
    And I click on ".uch-area" "css_element"
    And I type "1"
    And I should see "Atom 2: C, hydrogen atoms: 3, charge: 0, bound to: C1."
    And I press "Finish attempt ..."
    And "student" empties the chemistry answer on another device
    When I am on the "Quiz 1" "mod_quiz > View" page
    And I press "Continue your attempt"
    Then I should not see "They have been restored."
    And the browser should have no copies of chemistry answers
    When I click on ".uch-area" "css_element"
    And I type "1"
    And I should see "Atom 2: C, hydrogen atoms: 3, charge: 0, bound to: C1."
    And I press "Finish attempt ..."
    And I press "Submit all and finish"
    And I click on "Submit all and finish" "button" in the "Submit all your answers and finish?" "dialogue"
    Then the browser should have no copies of chemistry answers

  Scenario: An answer that was only saved automatically does not come back after it was changed on another device
    Given the following config values are set as admin:
      | autosaveperiod | 1 | quiz |
    And the following "users" exist:
      | username |
      | student  |
    And the following "course enrolments" exist:
      | user    | course | role    |
      | student | C1     | student |
    And the following "activities" exist:
      | activity | name   | course | idnumber |
      | quiz     | Quiz 1 | C1     | quiz1    |
    And quiz "Quiz 1" contains the following questions:
      | question | page |
      | Butanol  | 1    |
    And I am on the "Quiz 1" "mod_quiz > View" page logged in as "student"
    And I press "Attempt quiz"
    And I click on ".uch-area" "css_element"
    And I type "1"
    And I should see "Atom 2: C, hydrogen atoms: 3, charge: 0, bound to: C1."
    # The quiz has saved the answer by itself.
    And the browser should have no copies of chemistry answers
    When "student" empties the chemistry answer on another device without leaving the page
    And I reload the page
    Then I should not see "They have been restored."
