@qtype @qtype_unichem @javascript @accessibility
Feature: Answer chemistry calculations, equations and Lewis structures
  In order to practise general chemistry
  As a teacher
  I need tasks that students can fill in and that are graded part by part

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
      | questioncategory | qtype   | name         | template |
      | Test questions   | unichem | Acetic acid  | ice      |
      | Test questions   | unichem | Permanganate | redox    |
      | Test questions   | unichem | Nitrate      | lewis    |

  Scenario: Fill in the table in the preview
    When I am on the "Acetic acid" "core_question > preview" page logged in as "teacher"
    Then the ".uch-task" "css_element" should meet accessibility standards
    And I set the field "pH" to "2.68"
    And I set the field "Equilibrium, CH3COOH" to "0.5"
    And I press "Submit and finish"
    And I should see "Incorrect value"
    And I should see "The right answers are:"
    And the ".que.unichem" "css_element" should meet accessibility standards

  Scenario: Balance an equation in the preview
    When I am on the "Permanganate" "core_question > preview" page logged in as "teacher"
    Then the ".uch-task" "css_element" should meet accessibility standards
    And I set the field "Coefficient of MnO4−(aq) on the left" to "1"
    And I set the field "Coefficient of Fe2+(aq) on the left" to "1"
    And I press "Submit and finish"
    And I should see "Not balanced: O, charge"
    And the ".que.unichem" "css_element" should meet accessibility standards

  Scenario: Work out a Lewis structure in the preview
    When I am on the "Nitrate" "core_question > preview" page logged in as "teacher"
    Then the ".uch-task" "css_element" should meet accessibility standards
    And I set the field "Valence electrons in total" to "24"
    And I set the field "Bond order, O1–N2" to "2"
    And I set the field "Formal charge, N2" to "+1"
    And I press "Submit and finish"
    And I should see "The number of electrons in the structure is not right"
    And the ".que.unichem" "css_element" should meet accessibility standards

  Scenario: Mistakes in the definition are explained
    When I am on the "Acetic acid" "core_question > edit" page logged in as "teacher"
    And I press "Task as JSON"
    And I set the field "Task and key (JSON)" to "{\"mode\": \"stoichiometry\"}"
    And I press "id_submitbutton"
    Then I should see "The definition needs at least one of"
