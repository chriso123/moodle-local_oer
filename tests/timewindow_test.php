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
 * @copyright  2017-2022 Educational Technologies, Graz, University of Technology
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_oer;

use local_oer\time\time_settings;

/**
 * Class timewindow_testcase
 *
 * @covers \local_oer\time\time_settings
 */
final class timewindow_test extends \advanced_testcase {
    /**
     * Test daily release
     *
     * @return void
     * @throws \dml_exception
     */
    public function test_daily_upload(): void {
        $this->resetAfterTest(true);
        $time = '13:00';
        set_config(time_settings::CONF_RELEASETIME, time_settings::DAY, 'local_oer');
        set_config(time_settings::CONF_RELEASEHOUR, $time, 'local_oer');
        set_config(time_settings::CONF_CUSTOMDATES, '', 'local_oer');
        time_settings::set_next_upload_window();
        $updatetime = get_config('local_oer', time_settings::RELEASETIME);
        $compare = new \DateTime("tomorrow $time");
        $this->assertEquals($compare->getTimestamp(), $updatetime);
    }

    /**
     * Test weekly release
     *
     * @return void
     * @throws \dml_exception
     */
    public function test_weekly_upload(): void {
        $this->resetAfterTest(true);
        $time = '11:00';
        set_config(time_settings::CONF_RELEASETIME, time_settings::WEEK, 'local_oer');
        set_config(time_settings::CONF_RELEASEHOUR, $time, 'local_oer');
        set_config(time_settings::CONF_CUSTOMDATES, '', 'local_oer');
        time_settings::set_next_upload_window();
        $updatetime = get_config('local_oer', time_settings::RELEASETIME);
        $compare = new \DateTime("Monday next week $time");
        $this->assertEquals($compare->getTimestamp(), $updatetime);
    }

    /**
     * Test monthly release
     *
     * @return void
     * @throws \dml_exception
     */
    public function test_monthly_upload(): void {
        $this->resetAfterTest(true);
        $time = '00:00';
        set_config(time_settings::CONF_RELEASETIME, time_settings::MONTH, 'local_oer');
        set_config(time_settings::CONF_RELEASEHOUR, $time, 'local_oer');
        set_config(time_settings::CONF_CUSTOMDATES, '', 'local_oer');
        time_settings::set_next_upload_window();
        $updatetime = get_config('local_oer', time_settings::RELEASETIME);
        $compare = new \DateTime("first day of next month $time");
        $this->assertEquals($compare->getTimestamp(), $updatetime);
    }

    /**
     * Test custom dates, the next date in the future has to be used.
     *
     * The dates are relative to the current date, fixed dates would fail on some days of the year.
     *
     * @return void
     * @throws \dml_exception
     */
    public function test_custom_upload(): void {
        $this->resetAfterTest(true);
        $time = '12:30';
        set_config(time_settings::CONF_RELEASETIME, time_settings::CUSTOM, 'local_oer');
        set_config(time_settings::CONF_RELEASEHOUR, $time, 'local_oer');
        $soon = new \DateTime("+10 days $time");
        $later = new \DateTime("+40 days $time");
        $past = new \DateTime("-10 days $time");

        // The order of the dates is not relevant.
        $dates = [$later->format('d.m'), $past->format('d.m'), $soon->format('d.m')];
        set_config(time_settings::CONF_CUSTOMDATES, implode(';', $dates), 'local_oer');
        time_settings::set_next_upload_window();
        $this->assertEquals($soon->getTimestamp(), get_config('local_oer', time_settings::RELEASETIME));

        // Todays date is already over, so the next release is in one year.
        $today = new \DateTime("today $time");
        set_config(time_settings::CONF_CUSTOMDATES, $today->format('d.m'), 'local_oer');
        time_settings::set_next_upload_window();
        $next = new \DateTime((date('Y') + 1) . $today->format('-m-d') . " $time");
        $this->assertEquals($next->getTimestamp(), get_config('local_oer', time_settings::RELEASETIME));
    }

    /**
     * Test if the difference is calculated correctly.
     *
     * @return void
     * @throws \coding_exception
     */
    public function test_format_difference(): void {
        $this->resetAfterTest(true);
        $now = new \DateTime('now');
        $week = clone $now;
        $week->add(new \DateInterval('P7D'));

        $result = time_settings::format_difference($week->getTimestamp() - $now->getTimestamp());
        $this->assertEquals('7 days, 0 hours and 0 minutes', $result, 'Eventually the language string has changed.');
    }

    /**
     * Test get timeslot output.
     *
     * @return void
     * @throws \coding_exception
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_get_timeslot_output(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        require_once(__DIR__ . '/helper/testcourse.php');
        $helper = new testcourse();
        $course = $helper->generate_testcourse($this->getDataGenerator());
        $helper->sync_course_info($course->id);
        $helper->set_files_to($course->id, 5, true);
        $release = time() + 2 * DAYSECS + HOURSECS;
        set_config(time_settings::RELEASETIME, $release, 'local_oer');
        $html = time_settings::get_timeslot_output($course->id);
        $this->assertStringContainsString(userdate($release), $html);
        $this->assertStringContainsString('2 days', $html);

        $release = time() - DAYSECS;
        set_config(time_settings::RELEASETIME, $release, 'local_oer');
        $html = time_settings::get_timeslot_output($course->id);
        $this->assertStringNotContainsString(userdate($release), $html);
        $this->assertStringNotContainsString('days', $html);
    }
}
