@qtype @qtype_unichem @javascript @accessibility
Feature: Build complexes and fill crystal field diagrams
  In order to practise inorganic chemistry
  As a teacher
  I need complexes and diagrams that students work with by mouse or keyboard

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
      | Test questions   | unichem | Cobalt complex | complex  |

  Scenario: Build a complex with the fields and with the picture
    Given I am on the "Cobalt complex" "core_question > preview" page logged in as "teacher"
    And the ".uch-task" "css_element" should meet accessibility standards
    When I set the field "2. bottom" to "Cl⁻"
    And I set the field "3. front left" to "NH₃"
    And I set the field "4. front right" to "NH₃"
    And I set the field "5. back right" to "NH₃"
    And I set the field "6. back left" to "NH₃"
    And I click on "Cl⁻" "button" in the ".uch-ligands" "css_element"
    And I click on "//*[local-name()='svg']//*[local-name()='text'][text()='1']" "xpath_element" in the ".uch-complexpicture" "css_element"
    Then the field "1. top" matches value "Cl⁻"
    And I set the field "Point group (ligands count as points)" to "D4h"
    And I set the field "dxy" to "↑↓"
    And I set the field "dxz" to "↑↓"
    And I set the field "dyz" to "↑↓"
    And I set the field "Unpaired electrons" to "2"
    And I press "Submit and finish"
    And I should see "Incorrect value"
    And I should see "t2g: ↑↓ ↑↓ ↑↓"
    And the ".que.unichem" "css_element" should meet accessibility standards

  Scenario: Let students choose the geometry
    Given I am on the "Cobalt complex" "core_question > edit" page logged in as "teacher"
    When I press "Task as JSON"
    And I set the field "Task and key (JSON)" to multiline:
      """
      {
        "mode": "inorganic",
        "complex": {
          "metal": "Pt", "geometry": "square_planar", "choose_geometry": true,
          "ligands": ["Cl^-", {"name": "en", "donors": ["N", "N"]}],
          "positions": {"frontleft": "en a", "frontright": "en a", "backright": "Cl^-", "backleft": "Cl^-"}
        }
      }
      """
    And I set the field "Question name" to "Platinum complex"
    And I press "id_submitbutton"
    And I am on the "Platinum complex" "core_question > preview" page
    Then "[data-uch-site='1']" "css_element" should not be visible
    And I set the field "Geometry" to "square planar"
    And "[data-uch-site='5']" "css_element" should not be visible
    And I set the field "1. front left" to "Cl⁻"
    And I set the field "2. front right" to "Cl⁻"
    And I set the field "3. back right" to "en (b)"
    And I set the field "4. back left" to "en (b)"
    And I press "Submit and finish"
    And the state of "Build the complex" question is shown as "Correct"
    And the ".que.unichem" "css_element" should meet accessibility standards
