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

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

/**
 * Step definition for local_oer plugin.
 *
 * @package local_oer
 */
class behat_local_oer extends behat_base {
    /**
     * Convert page names to URLs for steps like 'When I am on the "local_oer > [page name]" page'.
     *
     * Recognised page names are:
     * | name            | description                                            |
     * | settings        | Settings of the plugin                                 |
     * | manage users    | List of users that are allowed or not allowed          |
     * | log             | Log entries                                            |
     * | release history | Courses with released files                            |
     * | release link    | Release history, opened with the parameter of the button |
     * | release time    | Form to set the time of the next release               |
     * | creators        | Public list of authorised users                        |
     *
     * @param string $page name of the page, with the component name removed e.g. 'log'.
     * @return moodle_url the corresponding URL.
     * @throws Exception with a meaningful error message if the specified page cannot be found.
     */
    protected function resolve_page_url(string $page): moodle_url {
        switch (strtolower($page)) {
            case 'settings':
                return new moodle_url('/admin/settings.php', ['section' => 'local_oer']);
            case 'manage users':
                return new moodle_url('/local/oer/views/manage.php');
            case 'log':
                return new moodle_url('/local/oer/views/log.php');
            case 'release history':
                return new moodle_url('/local/oer/views/releasehistory.php');
            case 'release link':
                return new moodle_url('/local/oer/views/releasehistory.php', ['create_snapshots' => 1]);
            case 'release time':
                return new moodle_url('/local/oer/views/time_config.php');
            case 'creators':
                return new moodle_url('/local/oer/views/creators.php');
            default:
                throw new Exception("Unrecognised page '{$page}'");
        }
    }

    /**
     * Named selectors of the plugin.
     *
     * An element is the card or the list entry of a file in the main view.
     * Usage: "Edit" "link" in the "lecture.pdf" "local_oer > Element"
     *
     * @return behat_component_named_selector[]
     */
    public static function get_partial_named_selectors(): array {
        return [
            new behat_component_named_selector('Element', [
                ".//*[@data-oerid and contains(normalize-space(.), %locator%)]",
            ]),
        ];
    }

    /**
     * Convert page names to URLs for steps like 'When I am on the "[identifier]" "[page type]" page'.
     *
     * Recognised page names are:
     * | type            | name meaning | description                  |
     * | local_oer > main page | OER Main page  | An overview page where teachers can see all oer elements of course |
     * | local_oer > zip download | OER ZIP download  | Download of all released files of the course |
     *
     * @param string $type identifies type of page. Example: when the page is "local_oer > main page", type will be "main page"
     * @param string $identifier used to gather additional information needed for the page url, like courseid.
     * @return moodle_url the corresponding URL.
     * @throws Exception with a meaningful error message if the specified page cannot be found.
     */
    protected function resolve_page_instance_url(string $type, string $identifier): moodle_url {
        switch (strtolower($type)) {
            case 'main page':
                $courseid = $this->get_course_id($identifier);
                return new moodle_url('/local/oer/views/main.php', ['id' => $courseid]);
            case 'zip download':
                $courseid = $this->get_course_id($identifier);
                return new moodle_url('/local/oer/views/main.php', ['id' => $courseid, 'download_zip' => 1]);
            default:
                throw new Exception("Unrecognised page type '{$type}'");
        }
    }

    /**
     * Check that the current user is not allowed to open a page of the plugin.
     *
     * A custom step is necessary, because every core step fails when a page shows an exception.
     *
     * @Then I should not have access to the OER :page page without the capability :capability
     * @param string $page Name of the page as defined in resolve_page_url
     * @param string $capability
     */
    public function i_should_not_have_access_to_the_page(string $page, string $capability): void {
        $this->assert_access_denied($this->resolve_page_url($page), $capability);
    }

    /**
     * Check that the current user is not allowed to open a page of the plugin in a course.
     *
     * @Then I should not have access to the OER :page page of :course without the capability :capability
     * @param string $page Name of the page as defined in resolve_page_instance_url
     * @param string $course
     * @param string $capability
     */
    public function i_should_not_have_access_to_the_page_of(string $page, string $course, string $capability): void {
        $this->assert_access_denied($this->resolve_page_instance_url($page, $course), $capability);
    }

    /**
     * Open the page and check the message about the missing capability.
     *
     * The page is left afterwards, because behat looks for exceptions on the page after every step.
     *
     * @param moodle_url $url
     * @param string $capability
     */
    private function assert_access_denied(moodle_url $url, string $capability): void {
        $this->getSession()->visit($this->locate_path($url->out_as_local_url(false)));
        $message = get_string('nopermissions', 'error', get_capability_string($capability));
        $this->assertSession()->pageTextContains($message);
        $this->getSession()->visit($this->locate_path('/'));
    }
}
