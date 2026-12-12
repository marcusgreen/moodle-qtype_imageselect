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

use qtype_imageselect\local\imageeditor\external\generate_image;
use qtype_imageselect\local\imageeditor\external\update_image;
use qtype_imageselect\local\imageeditor\imageeditor;

/**
 * Tests for the image editor's web services.
 *
 * @package    qtype_imageselect
 * @copyright  2026 Marcus Green
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(update_image::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(generate_image::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(imageeditor::class)]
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

    /**
     * An OpenAI provider with image generation, as the AI manager would return it.
     *
     * @param string $model the model set for image generation.
     * @param array $config extra provider settings, such as rate limits.
     * @return \core_ai\provider
     */
    protected function make_provider(string $model = 'dall-e-3', array $config = []): \core_ai\provider {
        $action = \core_ai\aiactions\generate_image::class;
        return new \aiprovider_openai\provider(
            enabled: true,
            name: 'Test images',
            config: json_encode($config + ['apikey' => 'test']),
            actionconfig: json_encode([$action => ['enabled' => true, 'settings' => ['model' => $model]]]),
            id: 1,
        );
    }

    /**
     * Set up a course, a teacher and a stand-in AI manager that returns $response.
     *
     * @param \core_ai\aiactions\responses\response_generate_image|null $response what the AI returns.
     * @param \core_ai\provider[]|null $providers the image providers, by default one with a model.
     * @param bool $courseai whether AI tools are on in the course.
     * @return \context_course the course context.
     */
    protected function setup_ai(
        ?\core_ai\aiactions\responses\response_generate_image $response = null,
        ?array $providers = null,
        bool $courseai = true,
    ): \context_course {
        $course = $this->getDataGenerator()->create_course();
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $this->setUser($teacher);
        $context = \context_course::instance($course->id);
        set_config(imageeditor::SETTING_AI, 1, imageeditor::COMPONENT);
        \core_ai\manager::user_policy_accepted($teacher->id, $context->id);

        $action = \core_ai\aiactions\generate_image::class;
        $providers = $providers ?? [$this->make_provider()];
        $manager = $this->createMock(\core_ai\manager::class);
        $manager->method('get_providers_for_actions')->willReturn([$action => $providers]);
        $manager->method('is_action_enabled')->willReturn(true);
        $manager->method('is_action_available')->willReturn((bool) $providers);
        $manager->method('is_action_enabled_in_context')->willReturn($courseai);
        if ($response) {
            $manager->expects($this->once())->method('process_action')->willReturn($response);
        }
        \core\di::set(\core_ai\manager::class, $manager);
        return $context;
    }

    /**
     * A generated image, as the AI provider leaves it in the user's draft area.
     *
     * @return \core_ai\aiactions\responses\response_generate_image
     */
    protected function ai_success(): \core_ai\aiactions\responses\response_generate_image {
        global $CFG, $USER;
        $file = get_file_storage()->create_file_from_pathname([
            'contextid' => \context_user::instance($USER->id)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => file_get_unused_draft_itemid(),
            'filepath' => '/',
            'filename' => 'generated.jpg',
        ], $CFG->dirroot . '/question/type/imageselect/tests/fixtures/sampleimages/large_1200x800.jpg');
        $response = new \core_ai\aiactions\responses\response_generate_image(success: true);
        $response->set_response_data(['draftfile' => $file, 'revisedprompt' => 'A cow']);
        return $response;
    }

    public function test_generate_image_into_draft_area(): void {
        global $USER;
        $this->resetAfterTest();
        $context = $this->setup_ai();
        // The stand-in needs the teacher set up first, to own the generated file.
        $manager = \core\di::get(\core_ai\manager::class);
        $manager->expects($this->once())->method('process_action')
            ->with($this->callback(fn($action) => $action instanceof \core_ai\aiactions\generate_image
                && $action->get_configuration('prompttext') === 'A cow'
                && $action->get_configuration('aspectratio') === 'square'))
            ->willReturn($this->ai_success());

        $draftitemid = file_get_unused_draft_itemid();
        $result = generate_image::execute($context->id, '  A cow ', $draftitemid);
        $result = \core_external\external_api::clean_returnvalue(generate_image::execute_returns(), $result);

        $this->assertTrue($result['success']);
        $this->assertStringContainsString('/draftfile.php/', $result['fileurl']);
        $usercontextid = \context_user::instance($USER->id)->id;
        $files = get_file_storage()->get_area_files($usercontextid, 'user', 'draft', $draftitemid, 'id', false);
        $this->assertCount(1, $files);
        $info = reset($files)->get_imageinfo();
        $this->assertLessThanOrEqual(imageeditor::MAX_SIZE, max($info['width'], $info['height']));
    }

    public function test_generate_image_failure_is_reported(): void {
        $this->resetAfterTest();
        $failure = new \core_ai\aiactions\responses\response_generate_image(
            success: false,
            errorcode: 500,
            error: 'Server error',
            errormessage: 'The provider is down',
        );
        $context = $this->setup_ai($failure);

        $result = generate_image::execute($context->id, 'A cow', file_get_unused_draft_itemid());

        $this->assertFalse($result['success']);
        $this->assertSame('The provider is down', $result['error']);
    }

    public function test_generate_image_needs_setting_and_capability(): void {
        $this->resetAfterTest();
        $context = $this->setup_ai();
        $this->assertTrue(imageeditor::can_generate_images($context));

        set_config(imageeditor::SETTING_AI, 0, imageeditor::COMPONENT);
        $this->assertFalse(imageeditor::can_generate_images($context));

        set_config(imageeditor::SETTING_AI, 1, imageeditor::COMPONENT);
        $student = $this->getDataGenerator()->create_and_enrol(get_course($context->instanceid), 'student');
        $this->setUser($student);
        $this->assertFalse(imageeditor::can_generate_images($context));
        $this->expectException(\moodle_exception::class);
        generate_image::execute($context->id, 'A cow', file_get_unused_draft_itemid());
    }

    public function test_generate_image_needs_policy_accepted(): void {
        $this->resetAfterTest();
        $context = $this->setup_ai();
        $other = $this->getDataGenerator()->create_and_enrol(get_course($context->instanceid), 'editingteacher');
        $this->setUser($other);

        $this->expectExceptionMessage(get_string('imageeditor_aipolicynotaccepted', imageeditor::COMPONENT));
        generate_image::execute($context->id, 'A cow', file_get_unused_draft_itemid());
    }

    public function test_ai_status_reasons(): void {
        $this->resetAfterTest();

        $context = $this->setup_ai();
        $status = imageeditor::get_ai_status($context);
        $this->assertTrue($status->available);
        $this->assertNull($status->reason);

        $context = $this->setup_ai(null, [$this->make_provider('')]);
        $this->assertSame(imageeditor::AI_NO_MODEL, imageeditor::get_ai_status($context)->reason);

        $context = $this->setup_ai(null, []);
        $this->assertSame(imageeditor::AI_NO_PROVIDER, imageeditor::get_ai_status($context)->reason);

        $context = $this->setup_ai(null, null, false);
        $this->assertSame(imageeditor::AI_COURSE_OFF, imageeditor::get_ai_status($context)->reason);

        set_config(imageeditor::SETTING_AI, 0, imageeditor::COMPONENT);
        $this->assertSame(imageeditor::AI_SETTING_OFF, imageeditor::get_ai_status($context)->reason);
    }

    public function test_ai_status_reads_rate_limit_without_using_it(): void {
        global $USER;
        $this->resetAfterTest();
        $provider = $this->make_provider('dall-e-3', ['enableuserratelimit' => 1, 'userratelimit' => 2]);
        $context = $this->setup_ai(null, [$provider]);
        $cache = \cache::make('core', 'ai_ratelimit');
        $key = "user_aiprovider_openai_{$USER->id}";

        // One request made: still allowed, and checking does not count as a request.
        $cache->set($key, ['count' => 1, 'start_time' => time()]);
        $this->assertNull(imageeditor::get_ai_status($context)->disabled);
        $this->assertSame(1, $cache->get($key)['count']);

        // Limit reached: still available, but with the reason.
        $cache->set($key, ['count' => 2, 'start_time' => time()]);
        $status = imageeditor::get_ai_status($context);
        $this->assertTrue($status->available);
        $this->assertSame(get_string('error:429:internaluser', 'core_ai'), $status->disabled);

        // An old count from an earlier hour does not limit.
        $cache->set($key, ['count' => 2, 'start_time' => time() - 2 * HOURSECS]);
        $this->assertNull(imageeditor::get_ai_status($context)->disabled);
    }

    public function test_backend_choice(): void {
        $this->resetAfterTest();
        $this->assertInstanceOf(\qtype_imageselect\local\imageeditor\ai\core_ai::class,
            \qtype_imageselect\local\imageeditor\ai\backend::get());
        set_config(imageeditor::SETTING_BACKEND, 'local_ai_manager', imageeditor::COMPONENT);
        $backend = \qtype_imageselect\local\imageeditor\ai\backend::get();
        $this->assertInstanceOf(\qtype_imageselect\local\imageeditor\ai\local_ai_manager::class, $backend);
        $this->assertSame('local_ai_manager', $backend->get_name());
        // An unknown value falls back to core AI.
        set_config(imageeditor::SETTING_BACKEND, 'tool_aiconnect', imageeditor::COMPONENT);
        $this->assertInstanceOf(\qtype_imageselect\local\imageeditor\ai\core_ai::class,
            \qtype_imageselect\local\imageeditor\ai\backend::get());
    }

    public function test_local_ai_manager_without_image_tool(): void {
        if (!\qtype_imageselect\local\imageeditor\ai\local_ai_manager::is_installed()) {
            $this->markTestSkipped('local_ai_manager is not installed.');
        }
        $this->resetAfterTest();
        $context = $this->setup_ai();
        set_config(imageeditor::SETTING_BACKEND, 'local_ai_manager', imageeditor::COMPONENT);

        // With no image generation tool set up, it is hidden or disabled, with a reason.
        $status = imageeditor::get_ai_status($context);
        $this->assertTrue(!$status->available || $status->disabled !== null);
        $this->assertNotEmpty($status->available ? $status->disabled : $status->message);

        if ($status->available) {
            // Generating is refused with the same reason, without calling the AI.
            $result = generate_image::execute($context->id, 'A cow', file_get_unused_draft_itemid());
            $this->assertFalse($result['success']);
            $this->assertSame($status->disabled, $result['error']);
        }
    }
}

