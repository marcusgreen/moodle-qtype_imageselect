<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace qtype_imageselect;

use qtype_imageselect\output\mobile;

/**
 * Tests for the Moodle app support.
 *
 * @package    qtype_imageselect
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(mobile::class)]
final class mobile_test extends \advanced_testcase {
    public function test_mobile_get_imageselect(): void {
        $content = mobile::mobile_get_imageselect(['appversioncode' => 44000]);

        $this->assertCount(1, $content['templates']);
        $this->assertSame('main', $content['templates'][0]['id']);
        $this->assertStringContainsString('question.choices', $content['templates'][0]['html']);
        $this->assertStringContainsString('componentInit', $content['javascript']);
    }

    public function test_handler_is_declared(): void {
        global $CFG;
        $addons = [];
        require($CFG->dirroot . '/question/type/imageselect/db/mobile.php');

        $handler = $addons['qtype_imageselect']['handlers']['imageselect'];
        $this->assertSame('CoreQuestionDelegate', $handler['delegate']);
        $this->assertTrue(method_exists(mobile::class, $handler['method']));
        $this->assertFileExists($CFG->dirroot . '/question/type/imageselect/mobile/styles_app.css');
        $this->assertFileExists($CFG->dirroot . '/question/type/imageselect/pix/icon.svg');
    }
}
