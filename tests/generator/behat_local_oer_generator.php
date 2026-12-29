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
 * Behat data generator.
 *
 * @package    local_oer
 * @author     Christian Ortner <christian.ortner@tugraz.at>
 * @copyright  2026 Educational Technologies, Graz, University of Technology
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Class behat_local_oer_generator
 *
 * Usage: the following "local_oer > elements" exist:
 */
class behat_local_oer_generator extends behat_generator_base {
    /**
     * Get the list of entities that can be created.
     *
     * The descriptions of the fields can be found in local_oer_generator.
     *
     * @return array[]
     */
    protected function get_creatable_entities(): array {
        $course = ['course' => 'courseid'];
        return [
            'elements' => [
                'singular' => 'element',
                'datagenerator' => 'element',
                'required' => ['course', 'file'],
                'switchids' => $course,
            ],
            'preferences' => [
                'singular' => 'preference',
                'datagenerator' => 'preference',
                'required' => ['course'],
                'switchids' => $course,
            ],
            'listed users' => [
                'singular' => 'listed user',
                'datagenerator' => 'listed_user',
                'required' => ['user'],
                'switchids' => ['user' => 'userid'],
            ],
            'external courses' => [
                'singular' => 'external course',
                'datagenerator' => 'external_course',
                'required' => ['course', 'coursecode', 'coursename'],
                'switchids' => $course,
            ],
            'releases' => [
                'singular' => 'release',
                'datagenerator' => 'release',
                'required' => ['course'],
                'switchids' => $course,
            ],
            'log entries' => [
                'singular' => 'log entry',
                'datagenerator' => 'log_entry',
                'required' => ['course', 'message'],
                'switchids' => $course,
            ],
        ];
    }
}
