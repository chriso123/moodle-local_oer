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

use local_oer\forms\person_form;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixtures/testmodule.php');

/**
 * Class person_form_test
 *
 * @covers \local_oer\forms\person_form
 */
final class person_form_test extends \advanced_testcase {
    /**
     * Just to run through the code and test for PHP and Moodle warnings/errors.
     *
     * @return void
     */
    public function test_validation(): void {
        $this->resetAfterTest();
        $mform = new person_form(null, ['creator' => 'preference']);
        $result = $mform->validation([], []);
        $this->assertEmpty($result);
    }

    /**
     * Test that only the roles of the subplugin are selectable.
     *
     * @return void
     */
    public function test_definition_for_subplugin(): void {
        $html = (new person_form(null, ['creator' => testmodule::class]))->render();
        $this->assertStringContainsString('value="Presenter"', $html);
        $this->assertStringContainsString('value="Publisher"', $html);
        $this->assertStringNotContainsString('value="Author"', $html);
        $this->assertStringNotContainsString('<table', $html, 'The overview is only needed for preferences.');
    }

    /**
     * Test that the roles of all subplugins and an overview is shown for preferences.
     *
     * @return void
     */
    public function test_definition_for_preference(): void {
        $this->resetAfterTest();
        set_config('enabledmodplugins', 'folder,resource', 'local_oer');
        $html = (new person_form(null, ['creator' => 'preference']))->render();
        $this->assertStringContainsString('value="Author"', $html);
        $this->assertStringContainsString('<table', $html);
        $this->assertStringContainsString(get_string('pluginname', 'mod_resource'), $html);
        $this->assertStringContainsString('*' . get_string('author', 'local_oer'), $html, 'Required roles are marked.');
    }
}
