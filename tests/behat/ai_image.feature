@qtype @qtype_imageselect @javascript
Feature: Generating images with AI in the imageselect question form
  As a site administrator
  In order to know why teachers cannot generate images with AI
  I need to see why the AI image row is missing from the question form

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
    And the following "activities" exist:
      | activity | name   | course |
      | quiz     | Quiz 1 | C1     |
    And the following "question categories" exist:
      | contextlevel    | reference | name           |
      | Activity module | Quiz 1    | Test questions |
    And the following "questions" exist:
      | questioncategory | qtype       | name    | template |
      | Test questions   | imageselect | Animals | animals  |

  Scenario: With no AI provider, only admins are told why there is no AI row
    Given the following config values are set as admin:
      | config          | value | plugin            |
      | aigenerateimage | 1     | qtype_imageselect |
    When I am on the "Animals" "core_question > edit" page logged in as "admin"
    Then I should see "no AI provider is enabled for image generation"
    And I should see "Only site administrators see this."
    And "#id_aigenerate" "css_element" should not exist
    And I log out
    When I am on the "Animals" "core_question > edit" page logged in as "teacher"
    Then I should not see "no AI provider is enabled for image generation"
    And "#id_aigenerate" "css_element" should not exist

  Scenario: Nothing is shown when the admin has turned AI images off
    When I am on the "Animals" "core_question > edit" page logged in as "admin"
    Then I should not see "Generate an image with AI"
    And "#id_aigenerate" "css_element" should not exist
