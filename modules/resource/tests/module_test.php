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
 * Graz University of Technology specific subplugin for Open Educational Resources Plugin.
 *
 * @package    oermod_resource
 * @author     Christian Ortner <christian.ortner@tugraz.at>
 * @copyright  2023 Educational Technologies, Graz, University of Technology
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace oermod_resource;

use local_oer\identifier;
use local_oer\modules\element;
use local_oer\testcourse;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../../../tests/helper/testcourse.php');
require_once(__DIR__ . '/../../../tests/helper/fromform.php');

/**
 * Class module_test
 *
 * @covers \oermod_resource\module
 */
final class module_test extends \advanced_testcase {
    /**
     * The testcourse created in setup.
     *
     * @var array
     */
    private $course = null;

    /**
     * Set up a testing environment.
     *
     * @return void
     * @throws \dml_exception
     */
    public function setUp(): void {
        parent::setUp();
        $this->setAdminUser();
        $helper = new testcourse();
        $course = $helper->generate_testcourse($this->getDataGenerator());
        $this->course = $course;
    }

    /**
     * Test load_data method.
     *
     * @return void
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_load_elements(): void {
        $this->resetAfterTest();
        $module = new module();
        $elements = $module->load_elements($this->course->id);

        $this->assertCount(5, $elements);
        foreach ($elements as $element) {
            $module->write_to_source($element);
        }

        $writeablefileds = $module->writable_fields();
        $this->assertEquals($writeablefileds, [['license', 'moodle']]);

        $supportedliscences = $module->supported_licences();
        $this->assertEquals(count($supportedliscences), 9);

        $supportedroles = $module->supported_roles();
        $this->assertEquals(count($supportedroles[0]), 4);
        $this->assertEquals(count($supportedroles[1]), 3);

        $this->assertEquals($module->set_element_to_release(iterator_to_array($elements)[0]), true);
    }

    /**
     * Test the values of a loaded element.
     *
     * @return void
     */
    public function test_load_elements_values(): void {
        global $CFG;
        $this->resetAfterTest();
        $helper = new testcourse();
        $course = $this->getDataGenerator()->create_course();
        $helper->generate_resource($course, $this->getDataGenerator(), 'lecture.pdf', null, 'content');

        $elements = (new module())->load_elements($course->id);
        $this->assertCount(1, $elements);
        $element = $elements->get_element_by_key(0);
        $this->assertSame(element::OERTYPE_MOODLEFILE, $element->get_type());
        $this->assertSame(module::class, $element->get_subplugin());
        $this->assertSame('lecture.pdf', $element->get_title());
        $this->assertSame('application/pdf', $element->get_mimetype());
        $this->assertSame(strlen('content'), $element->get_filesize());
        $this->assertSame('allrightsreserved', $element->get_license());
        $this->assertSame(['mod_resource' => ['pluginname', 'mod_resource']], $element->get_origin());
        $identifier = identifier::compose('moodle', $CFG->wwwroot, 'file', 'contenthash', sha1('content'));
        $this->assertSame($identifier, $element->get_identifier());
        $this->assertCount(1, $element->get_storedfiles());
        $this->assertCount(3, $element->get_information(), 'Mimetype, section and activity.');
    }

    /**
     * Test that a course without files does not have elements.
     *
     * @return void
     */
    public function test_load_elements_empty_course(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $this->assertCount(0, (new module())->load_elements($course->id));
    }

    /**
     * Test that the licence is written back to the file.
     *
     * @return void
     */
    public function test_write_to_source(): void {
        $this->resetAfterTest();
        $module = new module();
        $element = $module->load_elements($this->course->id)->get_element_by_key(0);
        $this->assertSame('allrightsreserved', $element->get_license());
        $element->set_license('cc-4.0');
        $module->write_to_source($element);
        $stored = $module->load_elements($this->course->id)->find_element('identifier', $element->get_identifier());
        $this->assertSame('cc-4.0', $stored->get_license());
    }
}
