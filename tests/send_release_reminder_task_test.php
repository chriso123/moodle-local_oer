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

use local_oer\task\send_release_reminder_task;
use local_oer\time\time_settings;
use local_oer\userlist\userlist;

/**
 * Class send_release_reminder_task_test
 *
 * @covers \local_oer\task\send_release_reminder_task
 */
final class send_release_reminder_task_test extends \advanced_testcase {
    /**
     * Test name of task.
     *
     * @return void
     */
    public function test_get_name(): void {
        $task = new send_release_reminder_task();
        $this->assertEquals(get_string('releaseremindertask', 'local_oer'), $task->get_name());
    }

    /**
     * Test that the reminder is only sent when it is enabled, and only once.
     *
     * @return void
     */
    public function test_execute(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $DB->insert_record('local_oer_userlist', [
            'userid' => $user->id,
            'type' => userlist::TYPE_A,
            'usermodified' => 2,
            'timecreated' => time(),
            'timemodified' => time(),
        ]);
        set_config('allowedlist', 1, 'local_oer');
        set_config(release_reminder::CONF_ENABLED, 0, 'local_oer');
        set_config(release_reminder::CONF_DAYSBEFORE, 1, 'local_oer');
        set_config(release_reminder::CONF_SUBJECT, 'Subject', 'local_oer');
        set_config(release_reminder::CONF_BODY, 'Body', 'local_oer');
        set_config(release_reminder::CONF_LASTSENT, 0, 'local_oer');
        set_config(time_settings::RELEASETIME, time() + HOURSECS, 'local_oer');

        $sink = $this->redirectEmails();
        $task = new send_release_reminder_task();
        $task->execute();
        $this->assertCount(0, $sink->get_messages(), 'The reminder is disabled.');

        set_config(release_reminder::CONF_ENABLED, 1, 'local_oer');
        $task->execute();
        $this->assertCount(1, $sink->get_messages());
        $this->assertSame($user->email, $sink->get_messages()[0]->to);

        $task->execute();
        $this->assertCount(1, $sink->get_messages(), 'The reminder is only sent once per release.');
    }
}
