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

use qtype_imageselect\local\imageeditor\external\update_image;
use qtype_imageselect\local\imageeditor\imageeditor;

/**
 * Tests for the image editor's web service.
 *
 * @package    qtype_imageselect
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(update_image::class)]
final class imageeditor_test extends \advanced_testcase {
    /**
     * A small PNG, base64 encoded.
     *
     * @return string
     */
    protected function png(): string {
        global $CFG;
        return base64_encode(file_get_contents($CFG->dirroot .
            '/question/type/imageselect/tests/fixtures/sampleimages/small_150x150.jpg'));
    }

    public function test_saves_into_own_draft_area(): void {
        global $USER;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $draftitemid = file_get_unused_draft_itemid();

        $result = update_image::execute([
            'imagedata' => $this->png(),
            'imagefilename' => 'photo.jpg',
            'draftitemid' => $draftitemid,
        ]);
        $result = \core_external\external_api::clean_returnvalue(update_image::execute_returns(), $result);

        $this->assertTrue($result['success']);
        $usercontextid = \context_user::instance($USER->id)->id;
        $files = get_file_storage()->get_area_files($usercontextid, 'user', 'draft', $draftitemid, 'id', false);
        $this->assertCount(1, $files);
        $file = reset($files);
        // Resized images are saved as PNG.
        $this->assertSame('photo.png', $file->get_filename());
        $this->assertStringContainsString('/draftfile.php/', $result['fileurl']);
        $this->assertLessThanOrEqual(imageeditor::MAX_SIZE, $file->get_imageinfo()['width']);
    }

    public function test_delete_clears_draft_area(): void {
        global $USER;
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        $draftitemid = file_get_unused_draft_itemid();
        update_image::execute(['imagedata' => $this->png(), 'imagefilename' => 'a.jpg', 'draftitemid' => $draftitemid]);

        $result = update_image::execute([
            'imagedata' => '',
            'imagefilename' => 'a.jpg',
            'draftitemid' => $draftitemid,
            'delete' => 1,
        ]);

        $this->assertTrue($result['success']);
        $usercontextid = \context_user::instance($USER->id)->id;
        $this->assertEmpty(get_file_storage()->get_area_files($usercontextid, 'user', 'draft', $draftitemid, 'id', false));
    }

    public function test_draft_item_id_is_required(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        $this->expectException(\invalid_parameter_exception::class);
        update_image::execute(['imagedata' => $this->png(), 'imagefilename' => 'a.jpg', 'draftitemid' => 0]);
    }

    public function test_function_is_declared(): void {
        global $DB;
        $this->resetAfterTest();
        $this->assertTrue($DB->record_exists('external_functions', ['name' => imageeditor::WS_FUNCTION]));
        $this->assertFalse($DB->record_exists('external_functions', ['name' => 'qtype_imageselect_imageeditable_update_image']));
    }
}
