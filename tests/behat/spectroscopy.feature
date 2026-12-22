@qtype @qtype_unichem @javascript @accessibility
Feature: Assign spectra and read titration curves
  In order to practise analytical chemistry
  As a teacher
  I need spectra and titration curves that students work with by mouse or keyboard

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
      | questioncategory | qtype   | name          | template  |
      | Test questions   | unichem | Ethyl acetate | spectra   |
      | Test questions   | unichem | Titration     | titration |

  Scenario: Assign peaks with the fields and with the structure
    Given I am on the "Ethyl acetate" "core_question > preview" page logged in as "teacher"
    And the ".uch-task" "css_element" should meet accessibility standards
    When I click on "Zoom in" "button" in the ".uch-spectrum" "css_element"
    Then I should see "7.5 – 2.5 ppm"
    And I click on "Whole spectrum" "button" in the ".uch-spectrum" "css_element"
    And I set the field "Atoms, 1H NMR, peak B at 2.04 ppm" to "C6"
    # The second field is current now, so go back to the first one and choose an atom in the structure with the keyboard.
    And I click on "Atoms, 1H NMR, peak A at 4.12 ppm" "field"
    And I press the shift tab key
    And I press the enter key
    And I should see "A: C1"
    And the field "Atoms, 1H NMR, peak A at 4.12 ppm" matches value "C1"
    And I press the enter key
    And I should see "A: nothing"
    And I set the field "Atoms, 1H NMR, peak A at 4.12 ppm" to "C2"
    And I set the field "Atoms, 1H NMR, peak C at 1.26 ppm" to "C1"
    And I press "Submit and finish"
    And I should see "Not answered"
    And I should see "Typical of esters."
    And the ".que.unichem" "css_element" should meet accessibility standards

  Scenario: Read a titration curve
    Given I am on the "Titration" "core_question > preview" page logged in as "teacher"
    And the ".uch-task" "css_element" should meet accessibility standards
    # The first point is the current one. The middle of the diagram lies inside the axes.
    When I click on ".uch-diagram" "css_element"
    Then the field "Half-equivalence point, volume" does not match value ""
    And the field "Half-equivalence point, pH" does not match value ""
    And I set the field "Half-equivalence point, volume" to "12.5"
    And I set the field "Half-equivalence point, pH" to "4.8"
    And I set the field "Equivalence point, volume" to "25"
    And I set the field "Equivalence point, pH" to "7"
    And I press "Submit and finish"
    And I should see "The volume is right, the other value is not"
    And I should see "25 mL, pH 8.73"
    And the ".que.unichem" "css_element" should meet accessibility standards

  Scenario: Import a spectrum on the editing form
    Given I am on the "Ethyl acetate" "core_question > edit" page logged in as "teacher"
    And the ".uch-keyeditor" "css_element" should meet accessibility standards
    When I set the field "SMILES, or contents of a MOL file (V2000) or a JCAMP-DX file with a spectrum" to "##TITLE= Broken"
    And I press "Import"
    Then I should see "The spectrum cannot be read."
    And I set the field "SMILES, or contents of a MOL file (V2000) or a JCAMP-DX file with a spectrum" to multiline:
      """
      ##TITLE= Imported sample
      ##DATA TYPE= MASS SPECTRUM
      ##PEAK TABLE= (XY..XY)
      43,100 61,15 88,5
      ##END=
      """
    And I press "Import"
    And I should not see "The spectrum cannot be read."
    And I should see "Spectrum 3: structure with numbered atoms"
    And I set the field "Question name" to "Three spectra"
    And I press "id_submitbutton"
    And I am on the "Three spectra" "core_question > preview" page
    And I should see "Imported sample"
    And I click on "Zoom in" "button" in the "(//*[contains(concat(' ', @class, ' '), ' uch-spectrum ')])[2]" "xpath_element"
    And I click on "Whole spectrum" "button" in the "(//*[contains(concat(' ', @class, ' '), ' uch-spectrum ')])[2]" "xpath_element"
    And I click on "Zoom in" "button" in the "(//*[contains(concat(' ', @class, ' '), ' uch-spectrum ')])[3]" "xpath_element"
    And I click on "Whole spectrum" "button" in the "(//*[contains(concat(' ', @class, ' '), ' uch-spectrum ')])[3]" "xpath_element"
