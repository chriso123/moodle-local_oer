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
 * @copyright  2023 Educational Technologies, Graz, University of Technology
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_oer;

/**
 * Class filelist_test
 *
 * @covers \local_oer\filelist
 */
final class filelist_test extends \advanced_testcase {
    /**
     * Testdata.
     *
     * @var array
     */
    private $data = [];

    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        require_once(__DIR__ . '/helper/testcourse.php');
        $helper = new testcourse();
        $course1 = $helper->generate_testcourse($this->getDataGenerator());
        $course2 = $helper->generate_testcourse($this->getDataGenerator());
        $helper->set_files_to($course1->id, 5);
        $helper->set_files_to($course2->id, 5);
        $this->data = [
                'helper' => $helper,
                'course1' => $course1,
                'course2' => $course2,
        ];
    }

    /**
     * Test get_course_files.
     *
     * @return void
     * @throws \coding_exception
     * @throws \moodle_exception
     */
    public function test_get_course_files(): void {
        $files = filelist::get_course_files($this->data['course1']->id);
        $this->assertCount(5, $files);
        $files = filelist::get_course_files($this->data['course2']->id);
        $this->assertCount(5, $files);
        $course = $this->getDataGenerator()->create_course();
        $files = filelist::get_course_files($course->id);
        $this->assertCount(0, $files);
    }

    /**
     * Test get_single_file.
     *
     * @return void
     * @throws \coding_exception
     * @throws \moodle_exception
     */
    public function test_get_single_file(): void {
        $identifier = $this->data['helper']->get_identifier_of_first_found_file($this->data['course2']);
        $file = filelist::get_single_file($this->data['course2']->id, $identifier);
        $this->assertIsObject($file);
        $this->assertInstanceOf('\local_oer\modules\element', $file);
        $this->assertEquals($identifier, $file->get_identifier());
    }

    /**
     * Test get_simple_filelist
     *
     * @return void
     * @throws \coding_exception
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_get_simple_filelist(): void {
        [$files, $sections] = filelist::get_simple_filelist($this->data['course1']->id);
        $this->assertIsArray($files);
        $this->assertIsArray($sections);
        $this->assertCount(5, $files);
        $this->assertCount(1, $sections);
        [$files, $sections] = filelist::get_simple_filelist($this->data['course2']->id);
        $this->assertIsArray($files);
        $this->assertIsArray($sections);
        $this->assertCount(5, $files);
        $this->assertCount(1, $sections);
        $course = $this->getDataGenerator()->create_course();
        [$files, $sections] = filelist::get_simple_filelist($course->id);
        $this->assertIsArray($files);
        $this->assertIsArray($sections);
        $this->assertCount(0, $files);
        $this->assertCount(0, $sections);

        // MDL-0 TODO: this method should be tested much more...
    }

    /**
     * Test get_simple_file
     *
     * @return void
     * @throws \coding_exception
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_get_simple_file(): void {
        $identifier = $this->data['helper']->get_identifier_of_first_found_file($this->data['course1']);
        $file = filelist::get_simple_file($this->data['course1']->id, $identifier);
        $this->assertIsArray($file);
        $this->assertEquals($identifier, $file['identifier']);
    }

    /**
     * Test that a file used multiple times in a course is only listed once, with the information of all usages.
     *
     * @return void
     */
    public function test_file_used_multiple_times(): void {
        $generator = $this->getDataGenerator();
        $helper = $this->data['helper'];
        set_config('enabledmodplugins', 'folder,resource', 'local_oer');
        $course = $generator->create_course();
        $helper->generate_resource($course, $generator, 'same.pdf', null, 'same content');
        $helper->generate_resource($course, $generator, 'same.pdf', null, 'same content');
        $helper->generate_folder($course, $generator, 'same.pdf', null, 'same content');
        $helper->generate_resource($course, $generator, 'other.pdf', null, 'other content');

        $elements = filelist::get_course_files($course->id);
        $this->assertCount(2, $elements);
        $element = $elements->find_element('title', 'same.pdf');
        $this->assertEqualsCanonicalizing(['mod_folder', 'mod_resource'], array_keys($element->get_origin()));
        $this->assertCount(3, $element->get_storedfiles());
        $element = $elements->find_element('title', 'other.pdf');
        $this->assertSame(['mod_resource'], array_keys($element->get_origin()));

        [$files, $origins] = filelist::get_simple_filelist($course->id);
        $this->assertCount(2, $files);
        $this->assertEqualsCanonicalizing(['mod_folder', 'mod_resource'], array_column($origins, 'origin'));
        foreach ($files as $file) {
            foreach ($file['information'] as $area) {
                $last = array_pop($area['fields']);
                $this->assertTrue($last['last']);
                $this->assertNotContains(true, array_column($area['fields'], 'last'));
            }
        }
    }

    /**
     * Test the values of a file for the frontend.
     *
     * @return void
     */
    public function test_get_simple_file_values(): void {
        global $DB;
        $course = $this->data['course1'];
        $identifier = $this->data['helper']->get_identifier_of_first_found_file($course);
        $file = filelist::get_simple_file($course->id, $identifier);
        $this->assertEquals(0, $file['upload']);
        $this->assertEquals(0, $file['ignore']);
        $this->assertTrue($file['writable']);
        $this->assertFalse($file['multiple']);
        $this->assertFalse($file['requirementsmet']);
        $this->assertEquals($course->id, $file['editor']);
        $this->assertSame(sha1($identifier), $file['idhash']);

        $DB->set_field('local_oer_elements', 'releasestate', 2, ['identifier' => $identifier]);
        $file = filelist::get_simple_file($course->id, $identifier);
        $this->assertEquals(0, $file['upload']);
        $this->assertEquals(1, $file['ignore']);
    }

    /**
     * Test that files without metadata are ignored when it is set in the preferences.
     *
     * @return void
     */
    public function test_ignore_preference(): void {
        global $DB;
        $course = $this->getDataGenerator()->create_course();
        $this->data['helper']->generate_resource($course, $this->getDataGenerator());
        $DB->insert_record('local_oer_preference', [
            'courseid' => $course->id,
            'state' => 2,
            'usermodified' => 2,
            'timecreated' => time(),
            'timemodified' => time(),
        ]);
        [$files] = filelist::get_simple_filelist($course->id);
        $this->assertEquals(1, $files[0]['ignore']);
    }

    /**
     * Test that the course metadata of a file can only be changed in the editor course and when the setting is active.
     *
     * @return void
     */
    public function test_coursetofile_only_in_editor_course(): void {
        $generator = $this->getDataGenerator();
        $helper = $this->data['helper'];
        $editor = $generator->create_course();
        $other = $generator->create_course();
        foreach ([$editor, $other] as $course) {
            $helper->generate_resource($course, $generator, 'shared.pdf', null, 'shared content');
        }
        $identifier = $helper->get_identifier_of_first_found_file($editor);
        $helper->set_file_to_non_release($editor->id, filelist::get_single_file($editor->id, $identifier));

        set_config('coursetofile', 0, 'local_oer');
        $this->assertFalse(filelist::get_simple_file($editor->id, $identifier)['coursetofile']);
        set_config('coursetofile', 1, 'local_oer');
        $this->assertTrue(filelist::get_simple_file($editor->id, $identifier)['coursetofile']);
        $file = filelist::get_simple_file($other->id, $identifier);
        $this->assertFalse($file['coursetofile']);
        $this->assertTrue($file['multiple']);
        $this->assertFalse($file['writable']);
    }
}
