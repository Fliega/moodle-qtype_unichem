@qtype @qtype_unichem @javascript @accessibility
Feature: Recorded steps and typical mistakes
  In order to settle disputes and to see what my students get wrong
  As a teacher
  I need to replay the steps of an answer and to count typical mistakes

  Background:
    Given the following config values are set as admin:
      | recording | 1 | qtype_unichem |
    And the following "users" exist:
      | username | firstname | lastname |
      | teacher  | Tina      | Teacher  |
      | student  | Sam       | Student  |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user    | course | role           |
      | teacher | C1     | editingteacher |
      | student | C1     | student        |
    And the following "activities" exist:
      | activity | name   | course | idnumber |
      | quiz     | Quiz 1 | C1     | quiz1    |
    And the following "question categories" exist:
      | contextlevel    | reference | name           |
      | Activity module | quiz1     | Test questions |
    And the following "questions" exist:
      | questioncategory | qtype   | name    | template |
      | Test questions   | unichem | Butanol | butanol  |
    And quiz "Quiz 1" contains the following questions:
      | question | page |
      | Butanol  | 1    |

  Scenario: Replay the steps of a student and see the mistakes of a quiz
    Given I am on the "Quiz 1" "quiz activity" page logged in as "student"
    When I press "Attempt quiz"
    Then I should see "The steps of your work on this question are recorded."
    And I click on ".uch-area" "css_element"
    And I type "1"
    And I type "o"
    And I should see "Atom 2: O, hydrogen atoms: 1, charge: 0, bound to: C1."
    And I follow "Finish attempt ..."
    And I press "Submit all and finish"
    And I click on "Submit all and finish" "button" in the "Submit all your answers and finish?" "dialogue"
    And I should not see "Recorded steps of this answer"
    And I log out

    And I am on the "Quiz 1" "mod_quiz > Grades report" page logged in as "teacher"
    And I follow "Review attempt"
    And I follow "Recorded steps of this answer"
    And I should see "The recorded steps lead to the submitted answer."
    And I should see "Step 1 of 5"
    And I should see "Left the page." in the ".uch-steps" "css_element"
    And the ".uch-replay" "css_element" should meet accessibility standards
    And I press "Step forward"
    And I should see "(R)-butan-2-ol: Added: C1." in the ".uch-moment" "css_element"
    And ".uch-state .uch-changed" "css_element" should exist
    And I press "Step forward"
    And I press "Step forward"
    And I should see "Changed: C2 → O2" in the ".uch-moment" "css_element"
    And I should see "Step 4 of 5"
    And I press "Play"
    And I should see "Step 5 of 5"

    And I am on the "Quiz 1" "mod_quiz > Grades report" page
    And I follow "Typical mistakes in chemistry questions"
    And I should see "Students with finished attempts: 1."
    And I should see "100%" in the "Butanol" "table_row"
    And the "#region-main" "css_element" should meet accessibility standards
