@qtype @qtype_imageselect @_file_upload @javascript
Feature: Edit selectable images in the imageselect question form
  As a teacher
  In order to prepare images for an imageselect question
  I need to be able to upload, crop, rotate, undo and delete images in the form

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
  Scenario: Upload an image into an empty slot
    Then image slot "1" should be empty
    And the "#id_imageitem_0_fieldset" "css_element" should meet accessibility standards with "best-practice" extra tests
    When I upload "question/type/imageselect/tests/fixtures/sampleimages/square_600x600.jpg" to image slot "1"
    And I press "Save" in image slot "1"
    Then image slot "1" should show an image
    And image slot "1" should not have unsaved edits
    And the "#id_imageitem_0_fieldset" "css_element" should meet accessibility standards with "best-practice" extra tests

  Scenario: Crop an image and apply the crop
    Given I upload "question/type/imageselect/tests/fixtures/sampleimages/wide_900x300.jpg" to image slot "1"
    And I press "Save" in image slot "1"
    And image slot "1" should show an image
    When I press "Crop image" in image slot "1"
    Then image slot "1" should be in crop mode
    When I press "1:1" in image slot "1"
    And I press "Apply" in image slot "1"
    Then image slot "1" should not be in crop mode
    And image slot "1" should have unsaved edits

  Scenario: Cancel a crop with the Escape key
    Given I upload "question/type/imageselect/tests/fixtures/sampleimages/square_600x600.jpg" to image slot "1"
    And I press "Save" in image slot "1"
    And image slot "1" should show an image
    When I press "Crop image" in image slot "1"
    Then image slot "1" should be in crop mode
    When I press the escape key
    Then image slot "1" should not be in crop mode
    And image slot "1" should not have unsaved edits

  Scenario: Rotate an image and undo the rotation
    Given I upload "question/type/imageselect/tests/fixtures/sampleimages/square_600x600.jpg" to image slot "1"
    And I press "Save" in image slot "1"
    And image slot "1" should show an image
    And the "Undo" tool in image slot "1" should be disabled
    When I press "Rotate right" in image slot "1"
    Then image slot "1" should have unsaved edits
    And the "Undo" tool in image slot "1" should be enabled
    When I press "Undo" in image slot "1"
    Then image slot "1" should not have unsaved edits
    And the "Undo" tool in image slot "1" should be disabled
    And the "Redo" tool in image slot "1" should be enabled

  Scenario: Reset an edited image to the original
    Given I upload "question/type/imageselect/tests/fixtures/sampleimages/square_600x600.jpg" to image slot "1"
    And I press "Save" in image slot "1"
    And image slot "1" should show an image
    When I press "Rotate left" in image slot "1"
    And I press "Flip horizontally" in image slot "1"
    Then image slot "1" should have unsaved edits
    When I press "Reset to original" in image slot "1"
    Then image slot "1" should not have unsaved edits
    And the "Reset to original" tool in image slot "1" should be disabled

  Scenario: Delete an image after confirming
    Given I upload "question/type/imageselect/tests/fixtures/sampleimages/square_600x600.jpg" to image slot "1"
    And I press "Save" in image slot "1"
    And image slot "1" should show an image
    When I press "Delete image" in image slot "1"
    And I press "Delete" in image slot "1"
    Then image slot "1" should be empty

  Scenario: Images are still shown after the question is saved
    Given I set the field "Question name" to "Image editor 001"
    And I set the field "Question text" to "Select the square"
    And I upload "question/type/imageselect/tests/fixtures/sampleimages/large_1200x800.jpg" to image slot "1"
    And I press "Save" in image slot "1"
    And image slot "1" should show an image
    And I set the field "id_fraction_0" to "1"
    When I click on "#id_submitbutton" "css_element"
    And I choose "Edit question" action for "Image editor 001" in the question bank
    Then image slot "1" should show an image
