@qtype @qtype_unichem @javascript @accessibility
Feature: Draw energy profiles, find rate laws and follow changes of a gas
  In order to practise physical chemistry
  As a teacher
  I need diagrams that students work with by mouse or keyboard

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
      | questioncategory | qtype   | name           | template |
      | Test questions   | unichem | Energy profile | profile  |
      | Test questions   | unichem | Gas cycle      | gas      |
      | Test questions   | unichem | Rate law       | rate     |

  Scenario: Draw an energy profile
    Given I am on the "Energy profile" "core_question > preview" page logged in as "teacher"
    And the ".uch-task" "css_element" should meet accessibility standards
    And "//*[local-name()='circle'][5]" "xpath_element" should not exist in the ".uch-profile" "css_element"
    When I set the field "TS 1" to "145"
    And I set the field "Intermediate" to "85"
    And I set the field "TS 2" to "115"
    And I set the field "Products" to "20"
    Then "//*[local-name()='circle'][5]" "xpath_element" should exist in the ".uch-profile" "css_element"
    And I set the field "Energy from the start to the highest transition state" to "95"
    And I press "Submit and finish"
    And I should see "Products < Reactants < Intermediate < TS 2 < TS 1"
    And the state of "energies" question is shown as "Correct"
    And the ".que.unichem" "css_element" should meet accessibility standards

  Scenario: Place a point of an energy profile with the mouse
    Given I am on the "Energy profile" "core_question > preview" page logged in as "teacher"
    When I click on ".uch-profile .uch-diagram" "css_element"
    # The middle of the diagram belongs to the third of five points.
    Then the field "Intermediate" does not match value ""
    And the field "TS 1" matches value ""

  Scenario: Follow a gas through a cycle
    Given I am on the "Gas cycle" "core_question > preview" page logged in as "teacher"
    And the ".uch-task" "css_element" should meet accessibility standards
    When I set the field "State 2, volume" to "20"
    And I set the field "State 2, pressure" to "2"
    And I click on ".uch-gas .uch-diagram" "css_element"
    Then the field "State 2, volume" does not match value "20"
    And I set the field "State 2, volume" to "20"
    And I set the field "State 2, pressure" to "2"
    And I set the field "State 3, volume" to "10"
    And I set the field "State 3, pressure" to "2"
    And I set the field "Change 1 → 2" to "isothermal (constant temperature)"
    And I set the field "Change 2 → 3" to "isobaric (constant pressure)"
    And I set the field "Change 3 → 1" to "isochoric (constant volume)"
    And I set the field "Work that the gas does on the whole path (negative if work is done on it)" to "773 J"
    And I press "Submit and finish"
    And the state of "energies" question is shown as "Correct"
    And the ".que.unichem" "css_element" should meet accessibility standards

  Scenario: Compare plots to find a rate law
    Given I am on the "Rate law" "core_question > preview" page logged in as "teacher"
    And the ".uch-task" "css_element" should meet accessibility standards
    When I set the field "Diagram" to "ln [N₂O₅] against time"
    Then "//*[local-name()='text'][text()='ln [N₂O₅]']" "xpath_element" should exist in the ".uch-dataset" "css_element"
    And I set the field "Order in N₂O₅" to "2"
    And I set the field "Plot that gives a straight line" to "1 / [N₂O₅] against time"
    And I set the field "Rate constant" to "0.115 L/(mol s)"
    And I set the field "Half-life at the first concentration" to "87"
    And I press "Submit and finish"
    And I should see "Right for your own answer above"
    And the ".que.unichem" "css_element" should meet accessibility standards

  Scenario: Start with an example
    Given I am on the "Rate law" "core_question > edit" page logged in as "teacher"
    When I press "Templates"
    And I set the field "Search" to "carbon dioxide phase"
    And I should not see "Phase diagram of water"
    And I press "Phase diagram of carbon dioxide"
    And I click on "Replace" "button" in the "Replace the task" "dialogue"
    And I set the field "Question name" to "Carbon dioxide"
    And I press "id_submitbutton"
    And I am on the "Carbon dioxide" "core_question > preview" page
    Then I should see "Region IV"
    And the ".uch-task" "css_element" should meet accessibility standards
