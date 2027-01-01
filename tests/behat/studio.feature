@qtype @qtype_unichem @javascript @accessibility
Feature: Write chemistry questions without JSON
  In order to write questions quickly
  As a teacher
  I need templates and a visual editor that shows me problems and a preview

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
      | Test questions   | unichem | Complex     | complex  |

  Scenario: Start from a template, change it and look at the preview
    Given I am on the "Acetic acid" "core_question > edit" page logged in as "teacher"
    And I should not see "Task and key (JSON)"
    When I press "Templates"
    And the ".uch-studio" "css_element" should meet accessibility standards
    And I set the field "Search" to "dilution"
    And I press "Dilution of a stock solution"
    And I click on "Replace" "button" in the "Replace the task" "dialogue"
    Then I should see "The task has no problems."
    And I click on "4. V(stock), 10.4, mL" "text"
    And I set the field "Right value" to "1O.4"
    And I should see "Before you can save, please correct:"
    And I set the field "Right value" to "10.5"
    And I should see "The task has no problems."
    And I press "Preview"
    And I should see "10.5 mL" in the ".uch-studio-preview" "css_element"
    And the ".uch-studio" "css_element" should meet accessibility standards
    And I press "Undo the last change"
    And I press "Undo the last change"
    And I should see "10.4 mL" in the ".uch-studio-preview" "css_element"
    And I set the field "Question name" to "Stock solution"
    And I press "id_submitbutton"
    And I am on the "Stock solution" "core_question > preview" page
    And I should see "V(stock)"

  Scenario: Build a table
    Given I am on the "Acetic acid" "core_question > edit" page logged in as "teacher"
    When I press "Add a column"
    And I set the field with xpath "//input[@aria-label='Name: Column 4']" to "Na^+"
    And I set the field with xpath "//input[@aria-label='Initial, Na^+']" to "0.1 M"
    And I click on "//input[@aria-label='Initial, Na^+: Shown to students']" "xpath_element"
    And I set the field with xpath "//input[@aria-label='Change, Na^+']" to "0"
    And I set the field with xpath "//input[@aria-label='Equilibrium, Na^+']" to "0.1"
    Then I should see "The task has no problems."
    And I set the field "Question name" to "Sodium"
    And I press "id_submitbutton"
    And I am on the "Sodium" "core_question > preview" page
    And I should see "Na+" in the ".uch-task" "css_element"

  Scenario: Change the kind of task and add a part
    Given I am on the "Complex" "core_question > edit" page logged in as "teacher"
    When I set the field "Kind of task" to "Kinetics and thermodynamics"
    And I click on "Replace" "button" in the "Replace the task" "dialogue"
    Then I should see "Energy profile" in the ".uch-studio-parts" "css_element"
    And I press "Add: Arrhenius plot"
    And I should see "Arrhenius plot" in the ".uch-studio-parts" "css_element"
    And I press "Remove: Energy profile"
    And I should not see "Energy profile" in the ".uch-studio-parts" "css_element"
    And I should see "The task has no problems."
    And the ".uch-studio" "css_element" should meet accessibility standards

  Scenario: Closing the question keeps the task, and a decimal comma is understood in lists of numbers
    Given I am on the "Complex" "core_question > edit" page logged in as "teacher"
    When I set the field "Kind of task" to "Kinetics and thermodynamics"
    And I click on "Close" "button" in the "Replace the task" "dialogue"
    Then the field "Kind of task" matches value "Complexes and crystal fields"
    When I set the field "Kind of task" to "Kinetics and thermodynamics"
    And I press the escape key
    Then "Replace the task" "dialogue" should not exist
    And the field "Kind of task" matches value "Complexes and crystal fields"
    When I set the field "Kind of task" to "Kinetics and thermodynamics"
    And I click on "Replace" "button" in the "Replace the task" "dialogue"
    And I press "Add: Arrhenius plot"
    And I press "Remove: Energy profile"
    And I set the field "Temperatures" to "300; 310,5; 320"
    And I set the field "Rate constants" to "0,5 1,25 3"
    Then I should see "The task has no problems."
    When I set the field "Question name" to "Decomposition of A & B"
    And I press "id_submitbutton"
    And I am on the "Decomposition of A & B" "core_question > edit" page
    Then the field "Temperatures" matches value "300, 310.5, 320"
    And the field "Rate constants" matches value "0.5, 1.25, 3"

  Scenario: The form stays open when the session has ended
    Given I am on the "Acetic acid" "core_question > edit" page logged in as "teacher"
    And I set the field "Question name" to "Vinegar"
    When I press "Preview" after the session of the chemistry page has ended
    Then the field "Question name" matches value "Vinegar"
