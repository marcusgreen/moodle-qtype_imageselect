@qtype @qtype_imageselect @_file_upload @javascript
Feature: Image editors in the imageselect question form
  As a teacher
  In order to prepare images for an imageselect question
  I need the images I add in the form to be saved with the question

  The editor itself is tested in local_imageeditor.

  Background:
    Given the following "users" exist:
      | username |
      | teacher  |
    And the following "courses" exist:
      | fullname | shortname | category |
      | Course 1 | C1        | 0        |
    And the following "course enrolments" exist:
      | user    | course | role           |
      | teacher | C1     | editingteacher |
    And I am on the "Course 1" "core_question > course question bank" page logged in as teacher
    And I press "Create a new question ..."
    And I set the field "Imageselect" to "1"
    And I click on "Add" "button" in the "Choose a question type to add" "dialogue"

  @accessibility
  Scenario: Each image slot has an empty image editor
    Then image editor "1" should be empty
    And the "#id_imageitem_0_fieldset" "css_element" should meet accessibility standards with "best-practice" extra tests

  Scenario: Images are still shown after the question is saved
    Given I set the field "Question name" to "Image editor 001"
    And I set the field "Question text" to "Select the square"
    And I upload "question/type/imageselect/tests/fixtures/sampleimages/large_1200x800.jpg" to image editor "1"
    And I press "Save" in image editor "1"
    And image editor "1" should show an image
    And I set the field "id_fraction_0" to "1"
    When I click on "#id_submitbutton" "css_element"
    And I choose "Edit question" action for "Image editor 001" in the question bank
    Then image editor "1" should show an image
