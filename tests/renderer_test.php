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

use local_oer\userlist\user_selector;
use local_oer\userlist\userlist;

/**
 * Class renderer_test
 *
 * @covers \local_oer_renderer
 */
final class renderer_test extends \advanced_testcase {
    /**
     * Test that the users are shown on the correct side of the form.
     *
     * @return void
     */
    public function test_oer_user_selector(): void {
        global $DB, $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        $PAGE->set_url('/local/oer/views/manage.php');
        $allowed = $this->getDataGenerator()->create_user(['firstname' => 'Ada', 'lastname' => 'Authorised']);
        $this->getDataGenerator()->create_user(['firstname' => 'Paul', 'lastname' => 'Potential']);
        $DB->insert_record('local_oer_userlist', [
            'userid' => $allowed->id,
            'type' => userlist::TYPE_A,
            'usermodified' => 2,
            'timecreated' => time(),
            'timemodified' => time(),
        ]);

        $options = new \stdClass();
        $options->alloweduserselector = new user_selector(
            'removeselect',
            ['displayallowedusers' => true, 'type' => userlist::TYPE_A]
        );
        $options->potentialuserselector = new user_selector('addselect', ['type' => userlist::TYPE_A]);
        $html = $PAGE->get_renderer('local_oer')->oer_user_selector($options);

        $this->assertStringContainsString('/local/oer/views/manage.php', $html);
        $this->assertStringContainsString('value="' . sesskey() . '"', $html);
        $existing = strpos($html, 'id="existingcell"');
        $buttons = strpos($html, 'id="buttonscell"');
        $potential = strpos($html, 'id="potentialcell"');
        $this->assertNotFalse($existing);
        $this->assertGreaterThan($existing, $buttons);
        $this->assertGreaterThan($buttons, $potential);

        $left = substr($html, $existing, $buttons - $existing);
        $middle = substr($html, $buttons, $potential - $buttons);
        $right = substr($html, $potential);
        $this->assertStringContainsString('Ada Authorised', $left);
        $this->assertStringNotContainsString('Paul Potential', $left);
        $this->assertStringContainsString('name="add"', $middle);
        $this->assertStringContainsString('name="remove"', $middle);
        $this->assertStringContainsString('Paul Potential', $right);
        $this->assertStringNotContainsString('Ada Authorised', $right);
    }
}
