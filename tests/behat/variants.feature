@qtype @qtype_unichem @javascript @accessibility
Feature: Give students different values in the same question
  In order to stop students from copying results
  As a teacher
  I need random variants that I can check before I save them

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

  Scenario: Start with an example and look at its variants
    Given I am on the "Acetic acid" "core_question > edit" page logged in as "teacher"
    And I expand all fieldsets
    When I press "Templates"
    And I press "Syntheses with random starting materials"
    And I click on "Replace" "button" in the "Replace the task" "dialogue"
    And I press "Show 5 variants with right answers"
    Then I should see "Variants 1 to 5 of 5"
    And I should see "propene" in the ".uch-variant-list" "css_element"
    And ".uch-key .uch-ready .uch-atom" "css_element" should exist in the ".uch-variant-list" "css_element"
    And I should not see "Show the next 5"
    And the ".uch-variants" "css_element" should meet accessibility standards
    And I press "Templates"
    And I press "Crystal fields of random ions"
    And I click on "Replace" "button" in the "Replace the task" "dialogue"
    And I press "Show 5 variants with right answers"
    And I should see "Variants 1 to 5 of 6"
    And I press "Show the next 5"
    And I should see "Variants 6 to 6 of 6"
    And I set the field "Question name" to "Ions"
    And I press "id_submitbutton"
    And I am on the "Ions" "core_question > preview" page
    And ".uch-task" "css_element" should exist

  Scenario: Mistakes in the rules are explained
    Given I am on the "Acetic acid" "core_question > edit" page logged in as "teacher"
    And I expand all fieldsets
    When I press "Show 5 variants with right answers"
    Then I should see "The rules need at least one entry"
    And I set the field "Rules for random variants (JSON)" to "{\"parameters\": {\"a\": {\"values\": [1, \"b\"]}}}"
    And I press "id_submitbutton"
    And I should see "Parameter \"a\" needs either"
