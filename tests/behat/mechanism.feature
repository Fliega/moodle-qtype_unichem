@qtype @qtype_unichem @javascript @accessibility
Feature: Draw mechanisms
  In order to practise reaction mechanisms
  As a teacher
  I need curved arrows and structures in several steps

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
      | questioncategory | qtype   | name         | template  |
      | Test questions   | unichem | Substitution | mechanism |

  Scenario: Draw arrows and the product with the keyboard
    Given I am on the "Substitution" "core_question > preview" page logged in as "teacher"
    And the ".que.unichem .formulation" "css_element" should meet accessibility standards
    And I should see "Step 1: Draw the arrows of the substitution"
    # The structure of the first step is given, so letters for elements do nothing.
    When I click on "Arrow for an electron pair" "button"
    And I press the tab key
    And I should see "Atom 1: O, hydrogen atoms: 1, charge: −, bound to: nothing."
    And I type "n"
    And I type "m"
    Then I should see "The arrow starts at O1."
    And I press the right key
    And I press the right key
    And I press the right key
    And I should see "Bond from C3 to Br4: Single bond."
    And I press the up key
    And I should see "Atom 3: C, hydrogen atoms: 1, charge: 0, bound to: C2, Br4, C5."
    And I type "m"
    And I should see "Curved arrow for an electron pair, from O1 to C3."
    And I press the right key
    And I press the down key
    And I press the right key
    And I should see "Bond from C3 to Br4: Single bond."
    And I type "m"
    And I press the right key
    And I type "m"
    And I should see "Curved arrow for an electron pair, from bond C3–Br4 to Br4."
    And the ".que.unichem" "css_element" should meet accessibility standards
    And I press "Submit and finish"
    And I should see "Partially correct"
    And I should see "O1 → C3, C3–Br4 → Br4"
    And the ".que.unichem" "css_element" should meet accessibility standards

  Scenario: Draw arrows with the mouse
    Given I am on the "Substitution" "core_question > preview" page logged in as "teacher"
    When I drag from "347,230" to "365,240" in drawing area "1"
    Then I should see "Curved arrow for an electron pair, from bond C3–Br4 to Br4."
    And I drag from "235,240" to "330,220" in drawing area "1"
    And I should see "Curved arrow for an electron pair, from O1 to C3."
    And I click on "Undo" "button"
    And I click on "Arrow for a single electron" "button"
    # A click on the atom and one on the end do the same as dragging.
    And I drag from "235,240" to "235,240" in drawing area "1"
    And I should see "The arrow starts at O1."
    And I drag from "330,220" to "330,220" in drawing area "1"
    And I should see "Curved arrow for a single electron, from O1 to C3."

  Scenario: Change a step on the editing form
    Given I am on the "Substitution" "core_question > edit" page logged in as "teacher"
    And the ".uch-keyeditor" "css_element" should meet accessibility standards
    When I set the field "Draw" to "Step 2: Right answer"
    And I set the field "SMILES, or contents of a MOL file (V2000) or a JCAMP-DX file with a spectrum" to "CCN"
    And I press "Import"
    And I set the field "Question name" to "New steps"
    And I press "id_submitbutton"
    And I am on the "New steps" "core_question > preview" page
    And I press "Submit and finish"
    Then I should see "C2H7N"
    And I should see "O1 → C3, C3–Br4 → Br4"
