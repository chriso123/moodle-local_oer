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

use local_oer\helper\devtools;

/**
 * Class devtools_test
 *
 * @covers \local_oer\helper\devtools
 */
final class devtools_test extends \advanced_testcase {
    /**
     * Test that the development functions are only available for administrators with developer debugging enabled.
     *
     * @return void
     * @throws \coding_exception
     * @throws \dml_exception
     */
    public function test_available(): void {
        global $CFG, $DB;
        $this->resetAfterTest();

        $manager = $this->getDataGenerator()->create_user();
        $roleid = $DB->get_field('role', 'id', ['shortname' => 'manager'], MUST_EXIST);
        role_assign($roleid, $manager->id, \context_system::instance());

        $CFG->debugdeveloper = true;
        $this->assertFalse(devtools::available(), 'Not logged in');
        $this->setUser($manager);
        $this->assertFalse(devtools::available(), 'A manager is not an administrator');
        $this->setAdminUser();
        $this->assertTrue(devtools::available());

        $CFG->debugdeveloper = false;
        $this->assertFalse(devtools::available(), 'Developer debugging is disabled');
    }
}
