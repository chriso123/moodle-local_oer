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

/**
 * Open Educational Resources Plugin
 *
 * @package    local_oer
 * @author     Christian Ortner <christian.ortner@tugraz.at>
 * @copyright  2026 Educational Technologies, Graz, University of Technology
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_oer;

use local_oer\forms\coursetofile_form;
use local_oer\forms\fileinfo_form;
use local_oer\metadata\courseinfo;
use local_oer\userlist\userlist;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/local/oer/lib.php');
require_once(__DIR__ . '/helper/testcourse.php');
require_once(__DIR__ . '/helper/fromform.php');

/**
 * Class lib_test
 *
 * @covers ::local_oer_extend_navigation_course
 * @covers ::local_oer_extend_navigation
 * @covers ::local_oer_output_fragment_formdata
 * @covers ::local_oer_output_fragment_personform
 * @covers ::local_oer_pluginfile
 * @covers ::local_oer_pre_user_delete
 */
final class lib_test extends \advanced_testcase {
    /**
     * Set up the test environment.
     *
     * @return void
     */
    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('allowedlist', 0, 'local_oer'); // Users are only blocked when they are listed.
    }

    /**
     * Test that the link in the course navigation is only added for users with the capability.
     *
     * @return void
     */
    public function test_extend_navigation_course(): void {
        $course = $this->getDataGenerator()->create_course();
        $context = \context_course::instance($course->id);

        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'student'));
        $node = new \navigation_node('Test');
        local_oer_extend_navigation_course($node, $course, $context);
        $this->assertCount(0, $node->children);

        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'editingteacher'));
        local_oer_extend_navigation_course($node, $course, $context);
        $this->assertCount(1, $node->children);
        $link = $node->children->last();
        $this->assertSame(get_string('oer_link', 'local_oer'), $link->text);
        $this->assertStringEndsWith('/local/oer/views/main.php?id=' . $course->id, $link->action->out(false));

        // No link on the frontpage, not even for admins.
        $this->setAdminUser();
        $node = new \navigation_node('Test');
        local_oer_extend_navigation_course($node, get_site(), \context_course::instance(SITEID));
        $this->assertCount(0, $node->children);
    }

    /**
     * Test that the link in the global navigation is only added in course context for users with the capability.
     *
     * @return void
     */
    public function test_extend_navigation(): void {
        global $PAGE;
        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');

        // The callback is called by the navigation.
        foreach ([[$student, false], [$teacher, true]] as [$user, $expected]) {
            $this->setUser($user);
            $PAGE = new \moodle_page();
            $PAGE->set_course($course);
            $PAGE->set_url('/course/view.php', ['id' => $course->id]);
            $navigation = new \global_navigation($PAGE);
            $navigation->initialise();
            $coursenode = $navigation->find($course->id, \navigation_node::TYPE_COURSE);
            $this->assertInstanceOf(\navigation_node::class, $coursenode);
            $link = $coursenode->find('oer', \navigation_node::TYPE_CUSTOM);
            $this->assertSame($expected, $link instanceof \navigation_node);
        }
        $this->assertStringEndsWith('/local/oer/views/main.php?id=' . $course->id, $link->action->out(false));
    }

    /**
     * Prepare a course with one file and an editing teacher.
     *
     * @return array [course, identifier]
     */
    private function prepare_course(): array {
        $this->setAdminUser();
        $helper = new testcourse();
        $course = $this->getDataGenerator()->create_course();
        $helper->generate_resource($course, $this->getDataGenerator(), 'lecture.pdf');
        $helper->sync_course_info($course->id);
        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'editingteacher'));
        return [$course, $helper->get_identifier_of_first_found_file($course)];
    }

    /**
     * Call the form fragment.
     *
     * @param int $courseid
     * @param string $formtype
     * @param array|null $params
     * @return string
     */
    private function fragment(int $courseid, string $formtype, ?array $params = null): string {
        $args = ['courseid' => $courseid, 'formtype' => $formtype];
        if (!is_null($params)) {
            if (isset($params['settings'])) {
                $params['settings'] = http_build_query($params['settings'], '', '&');
            }
            $args['params'] = json_encode($params);
        }
        return local_oer_output_fragment_formdata($args);
    }

    /**
     * Test the responses for missing or wrong arguments.
     *
     * @return void
     */
    public function test_output_fragment_formdata_wrong_arguments(): void {
        [$course] = $this->prepare_course();
        $this->assertSame('wrong arguments given', local_oer_output_fragment_formdata([]));
        $this->assertSame('wrong arguments given', local_oer_output_fragment_formdata(['courseid' => $course->id]));
        $this->assertSame('wrong arguments given', local_oer_output_fragment_formdata(['formtype' => 'CourseinfoForm']));
        $this->assertSame('Unknown form type submitted.', $this->fragment($course->id, 'DoesNotExist'));
        $this->assertSame('additional parameters missing.', $this->fragment($course->id, 'FileinfoForm'));
        foreach (['CourseinfoFormSave', 'FileinfoFormSave', 'PreferenceFormSave', 'CourseToFileFormSave'] as $type) {
            $this->assertSame('form data missing.', $this->fragment($course->id, $type));
        }
    }

    /**
     * All form types of the fragment.
     *
     * @return array
     */
    public static function formtype_provider(): array {
        return [
            ['CourseinfoForm'],
            ['CourseinfoFormSave'],
            ['FileinfoForm'],
            ['FileinfoFormSave'],
            ['PreferenceForm'],
            ['PreferenceFormSave'],
            ['CourseToFileForm'],
            ['CourseToFileFormSave'],
        ];
    }

    /**
     * Test that none of the forms can be used without the capability.
     *
     * @dataProvider formtype_provider
     * @param string $formtype
     * @return void
     */
    public function test_output_fragment_formdata_without_capability(string $formtype): void {
        [$course, $identifier] = $this->prepare_course();
        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'student'));
        $this->expectException(\required_capability_exception::class);
        $this->fragment($course->id, $formtype, ['identifier' => $identifier, 'settings' => ['courseid' => $course->id]]);
    }

    /**
     * Test that a teacher cannot use the forms of another course.
     *
     * @return void
     */
    public function test_output_fragment_formdata_other_course(): void {
        $this->prepare_course();
        $other = $this->getDataGenerator()->create_course();
        $this->expectException(\required_capability_exception::class);
        $this->fragment($other->id, 'PreferenceForm');
    }

    /**
     * Test that the identifier is validated.
     *
     * @return void
     */
    public function test_output_fragment_formdata_wrong_identifier(): void {
        [$course] = $this->prepare_course();
        $this->expectException(\coding_exception::class);
        $this->expectExceptionMessage('Identifier contains not allowed characters');
        $this->fragment($course->id, 'FileinfoForm', ['identifier' => 'oer:wrong']);
    }

    /**
     * Test to load and store the course metadata.
     *
     * @return void
     */
    public function test_output_fragment_courseinfo(): void {
        global $DB;
        [$course] = $this->prepare_course();
        $code = 'moodlecourse-' . $course->id;
        $html = $this->fragment($course->id, 'CourseinfoForm');
        $this->assertStringContainsString('name="coursename_' . $code . '"', $html);

        $settings = [
            'courseid' => $course->id,
            'coursename_' . $code => 'Overwritten name',
            'coursename_edited_' . $code => 1,
        ];
        $this->assertSame('{"saved":"true"}', $this->fragment($course->id, 'CourseinfoFormSave', ['settings' => $settings]));
        $record = $DB->get_record('local_oer_courseinfo', ['courseid' => $course->id]);
        $this->assertSame('Overwritten name', $record->coursename);
        $this->assertEquals(1, $record->coursename_edited);
    }

    /**
     * Test to load and store the metadata of a file.
     *
     * @return void
     */
    public function test_output_fragment_fileinfo(): void {
        global $DB, $USER;
        [$course, $identifier] = $this->prepare_course();
        $html = $this->fragment($course->id, 'FileinfoForm', ['identifier' => $identifier]);
        $this->assertStringContainsString('value="lecture.pdf"', $html);

        $settings = fromform::fileinfoform_submit($course->id, $identifier, 'New title', 'Text', 1, 'cc-4.0', 'en', 1, [], 0, 0);
        $params = ['identifier' => $identifier, 'settings' => $settings];
        $result = json_decode($this->fragment($course->id, 'FileinfoFormSave', $params));
        $this->assertSame('true', $result->saved);
        $record = $DB->get_record('local_oer_elements', ['identifier' => $identifier]);
        $this->assertSame('New title', $record->title);
        $this->assertEquals($USER->id, $record->usermodified);

        // The file cannot be released without an author, so the form is returned and nothing is stored.
        $params['settings']['upload'] = 1;
        $params['settings']['title'] = 'Not stored';
        $html = $this->fragment($course->id, 'FileinfoFormSave', $params);
        $this->assertStringContainsString('<form', $html);
        $record = $DB->get_record('local_oer_elements', ['identifier' => $identifier]);
        $this->assertSame('New title', $record->title);
        $this->assertEquals(0, $record->releasestate);
    }

    /**
     * Test to store preferences and reset a file to these preferences.
     *
     * @return void
     */
    public function test_output_fragment_preference_and_reset(): void {
        global $DB;
        [$course, $identifier] = $this->prepare_course();
        $this->assertStringContainsString('name="storedtags"', $this->fragment($course->id, 'PreferenceForm'));

        $settings = [
            'courseid' => $course->id,
            'context' => 1,
            'license' => 'cc-4.0',
            'storedperson' => '',
            'storedtags' => 'preferencetag',
            'language' => 'nopref',
            'resourcetype' => 'nopref',
            'ignore' => 0,
        ];
        $this->assertSame('{"saved":"true"}', $this->fragment($course->id, 'PreferenceFormSave', ['settings' => $settings]));
        $record = $DB->get_record('local_oer_preference', ['courseid' => $course->id]);
        $this->assertEquals(1, $record->context);
        $this->assertSame('preferencetag', $record->tags);
        $this->assertNull($record->language);

        $settings = fromform::fileinfoform_submit($course->id, $identifier, 'Title', 'Text', 1, 'cc-4.0', 'en', 1, [], 0, 1);
        $html = $this->fragment($course->id, 'FileinfoFormSave', [
            'identifier' => $identifier,
            'preference' => 'reset',
            'settings' => $settings,
        ]);
        $this->assertStringContainsString('value="preferencetag"', $html);
        $this->assertFalse(
            $DB->record_exists('local_oer_elements', ['identifier' => $identifier]),
            'A reset only changes the form, the user has to save it.'
        );
    }

    /**
     * Test to load and store which course metadata is added to a file.
     *
     * @return void
     */
    public function test_output_fragment_coursetofile(): void {
        global $DB;
        [$course, $identifier] = $this->prepare_course();
        $this->prepare_coursetofile($course->id, $identifier);
        $html = $this->fragment($course->id, 'CourseToFileForm', ['identifier' => $identifier]);
        $this->assertStringContainsString('<form', $html);

        // Add a second course mapping, so one of them can be disabled for the file.
        $info = courseinfo::get_default_metadata_object($course->id);
        $info->coursecode = 'external1';
        $info->coursename = 'External course';
        $DB->insert_record('local_oer_courseinfo', $info);
        $moodle = $course->id . coursetofile_form::COURSEINFO_SEPARATOR . 'moodlecourse-' . $course->id;
        $external = $course->id . coursetofile_form::COURSEINFO_SEPARATOR . 'external1';

        // At least one course has to be selected.
        $params = ['identifier' => $identifier, 'settings' => [$moodle => 0, $external => 0]];
        $html = $this->fragment($course->id, 'CourseToFileFormSave', $params);
        $this->assertStringContainsString('<form', $html);
        $this->assertEquals(0, $DB->count_records('local_oer_coursetofile'));

        $params['settings'][$moodle] = 1;
        $this->assertSame('{"saved":"true"}', $this->fragment($course->id, 'CourseToFileFormSave', $params));
        $record = $DB->get_record('local_oer_coursetofile', [], '*', MUST_EXIST);
        $this->assertSame('external1', $record->coursecode);
        $this->assertEquals(0, $record->state);
    }

    /**
     * Prepare a second course, where the current user has no access, and store metadata for it.
     *
     * @return array [course, identifier]
     */
    private function prepare_other_course(): array {
        global $DB, $USER;
        $teacher = $USER;
        $this->setAdminUser();
        $helper = new testcourse();
        $course = $this->getDataGenerator()->create_course();
        $helper->generate_resource($course, $this->getDataGenerator(), 'other.pdf', null, 'Content of the other course');
        $helper->sync_course_info($course->id);
        $identifier = $helper->get_identifier_of_first_found_file($course);
        $settings = fromform::fileinfoform_submit($course->id, $identifier, 'Other', 'Text', 1, 'cc-4.0', 'en', 1, [], 0, 0);
        (new fileinfo_form(null, ['courseid' => $course->id, 'identifier' => $identifier]))->update_metadata($settings);
        $DB->insert_record('local_oer_preference', (object) ['courseid' => $course->id, 'tags' => 'othertag']);
        $this->setUser($teacher);
        return [$course, $identifier];
    }

    /**
     * Test that the forms are always stored for the requested course and element.
     *
     * @return void
     */
    public function test_output_fragment_formdata_uses_requested_course(): void {
        global $DB;
        [$course, $identifier] = $this->prepare_course();
        [$other, $otheridentifier] = $this->prepare_other_course();
        $tables = ['local_oer_courseinfo', 'local_oer_elements', 'local_oer_preference'];
        $before = [];
        foreach ($tables as $table) {
            $before[$table] = $DB->get_records($table, ['courseid' => $other->id]);
            $this->assertCount(1, $before[$table]);
        }

        $code = 'moodlecourse-' . $other->id;
        $this->fragment($course->id, 'CourseinfoFormSave', ['settings' => [
            'courseid' => $other->id,
            'ignored_' . $code => 0,
            'coursename_' . $code => 'Changed',
            'coursename_edited_' . $code => 1,
        ]]);

        $preference = [
            'courseid' => $other->id,
            'context' => 1,
            'license' => 'cc-4.0',
            'storedperson' => '',
            'storedtags' => 'changedtag',
            'language' => 'nopref',
            'resourcetype' => 'nopref',
        ];
        $this->fragment($course->id, 'PreferenceFormSave', ['settings' => $preference]);

        $settings = fromform::fileinfoform_submit(
            $other->id,
            $otheridentifier,
            'Changed',
            'Text',
            1,
            'cc-4.0',
            'en',
            1,
            [],
            0,
            0
        );
        $this->fragment($course->id, 'FileinfoFormSave', ['identifier' => $identifier, 'settings' => $settings]);

        foreach ($tables as $table) {
            $this->assertEquals($before[$table], $DB->get_records($table, ['courseid' => $other->id]), $table);
        }
        $this->assertSame('Changed', $DB->get_field('local_oer_elements', 'title', ['identifier' => $identifier]));
        $this->assertSame('changedtag', $DB->get_field('local_oer_preference', 'tags', ['courseid' => $course->id]));

        // A reset loads the preferences of the requested course.
        $html = $this->fragment($course->id, 'FileinfoFormSave', [
            'identifier' => $identifier,
            'preference' => 'reset',
            'settings' => $settings,
        ]);
        $this->assertStringContainsString('changedtag', $html);
        $this->assertStringNotContainsString('othertag', $html);
    }

    /**
     * Enable the setting and store metadata for the file, so the course is the editor of it.
     *
     * @param int $courseid
     * @param string $identifier
     * @return void
     */
    private function prepare_coursetofile(int $courseid, string $identifier): void {
        set_config('coursetofile', 1, 'local_oer');
        $settings = fromform::fileinfoform_submit($courseid, $identifier, 'Title', 'Text', 1, 'cc-4.0', 'en', 1, [], 0, 0);
        $this->fragment($courseid, 'FileinfoFormSave', ['identifier' => $identifier, 'settings' => $settings]);
    }

    /**
     * Test that only metadata of courses that use the file can be selected.
     *
     * @return void
     */
    public function test_output_fragment_coursetofile_only_courses_of_file(): void {
        global $DB;
        [$course, $identifier] = $this->prepare_course();
        $this->prepare_coursetofile($course->id, $identifier);
        [$other] = $this->prepare_other_course();
        $own = $course->id . coursetofile_form::COURSEINFO_SEPARATOR . 'moodlecourse-' . $course->id;
        $foreign = $other->id . coursetofile_form::COURSEINFO_SEPARATOR . 'moodlecourse-' . $other->id;

        $params = ['identifier' => $identifier, 'settings' => [$own => 1, $foreign => 1]];
        $this->assertSame('{"saved":"true"}', $this->fragment($course->id, 'CourseToFileFormSave', $params));
        $this->assertFalse($DB->record_exists('local_oer_coursetofile', ['courseid' => $other->id]));
    }

    /**
     * Test that formatted course metadata is cleaned before it is shown.
     *
     * @return void
     */
    public function test_output_fragment_coursetofile_metadata_is_cleaned(): void {
        global $DB;
        [$course, $identifier] = $this->prepare_course();
        $this->prepare_coursetofile($course->id, $identifier);
        $DB->set_field('local_oer_courseinfo', 'description', "First line\r\n<b onclick=\"x()\">Second</b> line");
        $DB->set_field('local_oer_courseinfo', 'objectives', '<em onclick="x()">Goals</em>');
        $html = $this->fragment($course->id, 'CourseToFileForm', ['identifier' => $identifier]);
        $this->assertStringNotContainsString('onclick="x()"', $html);
        $this->assertMatchesRegularExpression('#First line<br ?/?><b>Second</b> line#', $html);
        $this->assertStringContainsString('<em>Goals</em>', $html);
    }

    /**
     * Test that the metadata of a released file cannot be changed anymore.
     *
     * @return void
     */
    public function test_output_fragment_fileinfo_released(): void {
        global $DB;
        [$course, $identifier] = $this->prepare_course();
        $person = ['{"role":"Author","firstname":"Ada","lastname":"Lovelace"}'];
        $settings = fromform::fileinfoform_submit($course->id, $identifier, 'Released', '', 1, 'cc-4.0', 'en', 1, $person, 1, 0);
        $this->fragment($course->id, 'FileinfoFormSave', ['identifier' => $identifier, 'settings' => $settings]);
        (new snapshot($course->id))->create_snapshot_of_course_files(1);
        $this->assertEquals(1, $DB->count_records('local_oer_snapshot'));

        $settings['title'] = 'Changed';
        try {
            $this->fragment($course->id, 'FileinfoFormSave', ['identifier' => $identifier, 'settings' => $settings]);
            $this->fail('An exception should have been thrown.');
        } catch (\moodle_exception $exception) {
            $this->assertSame('metadatanotwritable', $exception->errorcode);
        }
        $this->assertSame('Released', $DB->get_field('local_oer_elements', 'title', ['identifier' => $identifier]));
    }

    /**
     * Test that the values of the file form are cleaned before they are stored.
     *
     * @return void
     */
    public function test_output_fragment_fileinfo_values_are_cleaned(): void {
        global $DB;
        [$course, $identifier] = $this->prepare_course();
        $persons = [
            '{"role":"Author","firstname":"<b>Ädä</b>","lastname":"Lovelace","other":"value"}',
            '{"role":"Publisher","fullname":"TU Graz"}',
            '{"role":"Author"}',
            '"text"',
        ];
        $settings = fromform::fileinfoform_submit(
            $course->id,
            $identifier,
            '<b>Title</b> & 5 < 6',
            'if a<b',
            1,
            'cc-4.0',
            'en',
            1,
            $persons,
            1,
            0,
            ['<i>tag</i>', 'other']
        );
        $settings['creator'] = 'stdClass';
        $result = $this->fragment($course->id, 'FileinfoFormSave', ['identifier' => $identifier, 'settings' => $settings]);
        $this->assertSame('true', json_decode($result)->saved);
        $record = $DB->get_record('local_oer_elements', ['identifier' => $identifier]);
        $this->assertSame('Title & 5 < 6', $record->title);
        $this->assertSame('if a<b', $record->description);
        $this->assertSame('tag,other', $record->tags);
        $this->assertSame([
            ['role' => 'Author', 'firstname' => 'Ädä', 'lastname' => 'Lovelace'],
            ['role' => 'Publisher', 'fullname' => 'TU Graz'],
        ], json_decode($record->persons, true)['persons']);

        // Titles that have been stored before are cleaned for the list.
        $DB->set_field('local_oer_elements', 'title', '<b>Old</b>');
        $this->assertSame('Old', filelist::get_simple_file($course->id, $identifier)['title']);

        // A title that only consists of tags is empty.
        $settings['title'] = '<b></b>';
        $html = $this->fragment($course->id, 'FileinfoFormSave', ['identifier' => $identifier, 'settings' => $settings]);
        $this->assertStringContainsString('<form', $html);
    }

    /**
     * Values that are not available in the select fields.
     *
     * @return array
     */
    public static function select_value_provider(): array {
        return [
            'Context' => ['context', '99'],
            'Licence' => ['license', 'unknownlicence'],
            'Language' => ['language', 'xyz'],
            'Resource type' => ['resourcetype', '99'],
            'List instead of a value' => ['context', ['1']],
        ];
    }

    /**
     * Test that unknown values of select fields are not stored.
     *
     * @dataProvider select_value_provider
     * @param string $field
     * @param string|array $value
     * @return void
     */
    public function test_output_fragment_unknown_select_values(string $field, $value): void {
        global $DB;
        [$course, $identifier] = $this->prepare_course();
        $settings = fromform::fileinfoform_submit($course->id, $identifier, 'Title', '', 1, 'cc-4.0', 'en', 1, [], 0, 0);
        $settings[$field] = $value;
        $html = $this->fragment($course->id, 'FileinfoFormSave', ['identifier' => $identifier, 'settings' => $settings]);
        $this->assertStringContainsString('<form', $html);
        $html = $this->fragment($course->id, 'PreferenceFormSave', ['settings' => $settings]);
        $this->assertStringContainsString('<form', $html);
        $this->assertEquals(0, $DB->count_records('local_oer_elements'));
        $this->assertEquals(0, $DB->count_records('local_oer_preference'));
    }

    /**
     * Test that checkboxes and the language of the course metadata are checked.
     *
     * @return void
     */
    public function test_output_fragment_courseinfo_values_are_checked(): void {
        global $DB;
        [$course] = $this->prepare_course();
        $code = 'moodlecourse-' . $course->id;
        $settings = [
            'ignored_' . $code => 0,
            'coursename_' . $code => 'New name',
            'coursename_edited_' . $code => 'text',
            'language_' . $code => '<b',
            'language_edited_' . $code => 1,
        ];
        $html = $this->fragment($course->id, 'CourseinfoFormSave', ['settings' => $settings]);
        $this->assertStringContainsString('<form', $html);

        $settings['language_' . $code] = 'en';
        $this->assertSame('{"saved":"true"}', $this->fragment($course->id, 'CourseinfoFormSave', ['settings' => $settings]));
        $record = $DB->get_record('local_oer_courseinfo', ['courseid' => $course->id], '*', MUST_EXIST);
        $this->assertSame('New name', $record->coursename);
        $this->assertEquals(1, $record->coursename_edited);
        $this->assertSame('en', $record->language);
    }

    /**
     * Form types to select the course metadata of a file.
     *
     * @return array
     */
    public static function coursetofile_provider(): array {
        return [
            'Load, setting disabled' => ['CourseToFileForm', false],
            'Save, setting disabled' => ['CourseToFileFormSave', false],
            'Load, course is not the editor' => ['CourseToFileForm', true],
            'Save, course is not the editor' => ['CourseToFileFormSave', true],
        ];
    }

    /**
     * Test that the course metadata of a file can only be selected in the editor course when the setting is enabled.
     *
     * @dataProvider coursetofile_provider
     * @param string $formtype
     * @param bool $enabled
     * @return void
     */
    public function test_output_fragment_coursetofile_not_allowed(string $formtype, bool $enabled): void {
        [$course, $identifier] = $this->prepare_course();
        if ($enabled) {
            set_config('coursetofile', 1, 'local_oer');
        } else {
            $this->prepare_coursetofile($course->id, $identifier);
            set_config('coursetofile', 0, 'local_oer');
        }
        $key = $course->id . coursetofile_form::COURSEINFO_SEPARATOR . 'moodlecourse-' . $course->id;
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('nopermissions', 'error', get_string('coursetofile', 'local_oer')));
        $this->fragment($course->id, $formtype, ['identifier' => $identifier, 'settings' => [$key => 1]]);
    }

    /**
     * Test the form to add people.
     *
     * @return void
     */
    public function test_output_fragment_personform(): void {
        [$course] = $this->prepare_course();
        $args = ['creator' => 'oermod_resource\module', 'context' => \context_course::instance($course->id)];
        $html = local_oer_output_fragment_personform($args);
        $this->assertStringContainsString('name="firstname"', $html);
        $this->assertStringContainsString('name="lastname"', $html);
        $this->assertStringContainsString('value="Author"', $html);
        $this->assertStringContainsString('value="Publisher"', $html);

        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'student'));
        $this->expectException(\required_capability_exception::class);
        local_oer_output_fragment_personform($args);
    }

    /**
     * Test that the forms cannot be used by teachers that are not on the list of allowed users.
     *
     * @dataProvider formtype_provider
     * @param string $formtype
     * @return void
     */
    public function test_output_fragment_formdata_user_not_allowed(string $formtype): void {
        [$course, $identifier] = $this->prepare_course();
        set_config('allowedlist', 1, 'local_oer');
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('nopermissions', 'error', get_string('oer_link', 'local_oer')));
        $this->fragment($course->id, $formtype, ['identifier' => $identifier, 'settings' => ['courseid' => $course->id]]);
    }

    /**
     * Test that the form to add people cannot be used by teachers that are not on the list of allowed users.
     *
     * @return void
     */
    public function test_output_fragment_personform_user_not_allowed(): void {
        [$course] = $this->prepare_course();
        set_config('allowedlist', 1, 'local_oer');
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('nopermissions', 'error', get_string('oer_link', 'local_oer')));
        $context = \context_course::instance($course->id);
        local_oer_output_fragment_personform(['creator' => 'oermod_resource\module', 'context' => $context]);
    }

    /**
     * Call the pluginfile callback.
     *
     * @param string $filearea
     * @param int $snapshotid
     * @return void
     */
    private function pluginfile(string $filearea, int $snapshotid): void {
        local_oer_pluginfile(null, null, \context_system::instance(), $filearea, [$snapshotid, 'file'], false);
    }

    /**
     * Test that no file is served when the public service is deactivated.
     *
     * @return void
     */
    public function test_pluginfile_service_deactivated(): void {
        set_config('pullservice', 0, 'local_oer');
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage('is not activated on this system');
        $this->pluginfile('public', 1);
    }

    /**
     * Test that only the public file area is served.
     *
     * @return void
     */
    public function test_pluginfile_wrong_filearea(): void {
        set_config('pullservice', 1, 'local_oer');
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage('File not found.');
        $this->pluginfile('private', 1);
    }

    /**
     * Test that a file without release is not served.
     *
     * @return void
     */
    public function test_pluginfile_not_released(): void {
        set_config('pullservice', 1, 'local_oer');
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage('File not found.');
        $this->pluginfile('public', 123456);
    }

    /**
     * Test that a released file that has been deleted in the course is not served.
     *
     * @return void
     */
    public function test_pluginfile_deleted_file(): void {
        global $DB;
        $this->setAdminUser();
        set_config('pullservice', 1, 'local_oer');
        $helper = new testcourse();
        $course = $this->getDataGenerator()->create_course();
        $resource = $helper->generate_resource($course, $this->getDataGenerator());
        $helper->sync_course_info($course->id);
        $helper->set_files_to($course->id, 1, true);
        (new snapshot($course->id))->create_snapshot_of_course_files(1);
        $released = $DB->get_record('local_oer_snapshot', [], '*', MUST_EXIST);
        course_delete_module($resource->cmid);

        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage('File not found.');
        $this->pluginfile('public', $released->id);
    }

    /**
     * Test that a deleted user is replaced with the admin and removed from the userlist.
     *
     * @return void
     */
    public function test_pre_user_delete(): void {
        global $DB;
        $deleted = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        foreach ([$deleted, $other] as $user) {
            $DB->insert_record('local_oer_userlist', [
                'userid' => $user->id,
                'type' => userlist::TYPE_A,
                'usermodified' => 2,
                'timecreated' => time(),
                'timemodified' => time(),
            ]);
            $this->setUser($user);
            logger::add(1, logger::LOGSUCCESS, 'Log of user ' . $user->id);
        }

        // The callback is called by the core function.
        delete_user($deleted);

        $this->assertFalse($DB->record_exists('local_oer_userlist', ['userid' => $deleted->id]));
        $this->assertTrue($DB->record_exists('local_oer_userlist', ['userid' => $other->id]));
        $this->assertFalse($DB->record_exists('local_oer_log', ['usermodified' => $deleted->id]));
        $this->assertTrue($DB->record_exists('local_oer_log', ['usermodified' => $other->id]));
        $log = $DB->get_records_select('local_oer_log', $DB->sql_like('message', '?'), ['Log of user ' . $deleted->id]);
        $this->assertCount(1, $log);
        $this->assertEquals(get_admin()->id, reset($log)->usermodified);
    }
}
