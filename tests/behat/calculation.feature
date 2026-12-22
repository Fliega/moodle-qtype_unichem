@qtype @qtype_unichem @javascript @accessibility
Feature: Answer a chemistry calculation
  In order to practise equilibrium problems
  As a teacher
  I need a table that students can fill in and that is graded cell by cell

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
      | questioncategory | qtype   | name        | template |
      | Test questions   | unichem | Acetic acid | ice      |

  Scenario: Fill in the table in the preview
    When I am on the "Acetic acid" "core_question > preview" page logged in as "teacher"
    Then the ".uch-task" "css_element" should meet accessibility standards
    And I set the field "pH" to "2.68"
    And I set the field "Equilibrium, CH3COOH" to "0.5"
    And I press "Submit and finish"
    And I should see "Incorrect value"
    And I should see "The right answers are:"
    And the ".que.unichem" "css_element" should meet accessibility standards

  Scenario: Mistakes in the definition are explained
    When I am on the "Acetic acid" "core_question > edit" page logged in as "teacher"
    And I set the field "Task and key (JSON)" to "{\"mode\": \"stoichiometry\"}"
    And I press "id_submitbutton"
    Then I should see "must be a list of 1 to 100 cells"
