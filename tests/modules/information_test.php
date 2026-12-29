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
 * @copyright  2024 Educational Technologies, Graz, University of Technology
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_oer;

use local_oer\modules\information;

/**
 * Test information class
 *
 * @covers \local_oer\modules\information
 */
final class information_test extends \advanced_testcase {
    /**
     * Set up test environment.
     *
     * @return void
     */
    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
    }

    /**
     * Test the set and get area method.
     *
     * @return void
     * @throws \coding_exception
     */
    public function test_set_get_area(): void {
        $information = new information();
        $information->set_area('pluginname', 'local_oer');
        $this->assertEquals(get_string('pluginname', 'local_oer'), $information->get_area());
    }

    /**
     * Test set and get name method.
     *
     * @return void
     */
    public function test_set_get_name(): void {
        $information = new information();
        $information->set_name('abc');
        $this->assertEquals('abc', $information->get_name());
    }

    /**
     * Test set and get url, and has url method.
     *
     * @return void
     * @throws \invalid_parameter_exception
     */
    public function test_set_get_url_and_hasurl(): void {
        $information = new information();
        $this->assertFalse($information->get_hasurl());
        $information->set_url('http://localhost');
        $this->assertEquals('http://localhost', $information->get_url());
        $this->assertTrue($information->get_hasurl());
        $information->set_url(null);
        $this->assertEmpty($information->get_url());
        $this->assertFalse($information->get_hasurl());
        $this->expectException('invalid_parameter_exception');
        $information->set_url('$nourl');
    }

    /**
     * Test get id method.
     *
     * @return void
     * @throws \coding_exception
     */
    public function test_set_get_id(): void {
        $information = new information();
        $this->assertNull($information->get_id());
        $information->set_area('pluginname', 'local_oer');
        $this->assertNull($information->get_id());
        $information->set_name('abc');
        $this->assertNotNull($information->get_id());
        $hash = sha1(get_string('pluginname', 'local_oer') . 'abc');
        $this->assertEquals($hash, $information->get_id());
    }

    /**
     * Test set and get metadatafield method.
     *
     * @return void
     */
    public function test_set_get_metadatafield(): void {
        $information = new information();
        $this->assertSame('', $information->get_metadatafield());
        $information->set_metadatafield('duration');
        $this->assertSame('duration', $information->get_metadatafield());
        $information->set_metadatafield(null);
        $this->assertNull($information->get_metadatafield());
        $this->expectException('invalid_parameter_exception');
        $information->set_metadatafield('not_allowed 1');
    }

    /**
     * Test set and get raw data method.
     *
     * @return void
     */
    public function test_set_get_raw_data(): void {
        $information = new information();
        $this->assertSame('', $information->get_raw_data());
        $information->set_raw_data('äöü <b>raw</b>');
        $this->assertSame('äöü <b>raw</b>', $information->get_raw_data());
    }

    /**
     * Test that all necessary fields are needed for a valid information.
     *
     * @return void
     */
    public function test_validate_info(): void {
        $information = new information();
        $this->assertFalse($information->validate_info());
        $information->set_area('pluginname', 'local_oer');
        $this->assertFalse($information->validate_info(), 'Name is missing.');
        $information->set_name('abc');
        $this->assertFalse($information->validate_info(), 'The metadata field is not ignored, so raw data is needed.');
        $information->set_raw_data('abc');
        $this->assertTrue($information->validate_info());
        $information->set_raw_data('');
        $information->set_metadatafield(null);
        $this->assertTrue($information->validate_info(), 'Raw data is not needed when it is not added to the release.');
    }
}
