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

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/adminlib.php');
require_once($CFG->dirroot . '/local/oer/adminlib.php');

/**
 * Class adminlib_test
 *
 * @covers \oersubplugins_settings
 * @covers \local_oer_json_setting_textarea
 */
final class adminlib_test extends \advanced_testcase {
    /**
     * Test the parts of the setting that do nothing, the subplugins are managed in subplugins.php.
     *
     * @return void
     */
    public function test_oersubplugins_settings_does_not_store_anything(): void {
        $this->resetAfterTest();
        $before = (array) get_config('local_oer');
        $setting = new \oersubplugins_settings();
        $this->assertTrue($setting->nosave);
        $this->assertTrue($setting->get_setting());
        $this->assertTrue($setting->get_defaultsetting());
        $this->assertSame('', $setting->write_setting('something'));
        $this->assertEquals($before, (array) get_config('local_oer'));
    }

    /**
     * Search strings for the admin search.
     *
     * @return array
     */
    public static function is_related_provider(): array {
        return [
            'Name of the setting' => ['oersubplugins', true],
            'Shortname of a subplugin' => ['resou', true],
            'Shortname in upper case' => ['FOLDER', true],
            'Not related' => ['doesnotexist', false],
        ];
    }

    /**
     * Test that the setting is found in the admin search.
     *
     * @dataProvider is_related_provider
     * @param string $query
     * @param bool $expected
     * @return void
     */
    public function test_oersubplugins_settings_is_related(string $query, bool $expected): void {
        $setting = new \oersubplugins_settings();
        $this->assertSame($expected, $setting->is_related($query));
    }

    /**
     * Test that a subplugin is found with its full name.
     *
     * @return void
     */
    public function test_oersubplugins_settings_is_related_with_plugin_name(): void {
        $setting = new \oersubplugins_settings();
        $this->assertTrue($setting->is_related(get_string('pluginname', 'oermod_resource')));
    }

    /**
     * Test the table with all subplugins.
     *
     * @return void
     */
    public function test_oersubplugins_settings_output_html(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('enabledmodplugins', 'resource', 'local_oer');
        \core_plugin_manager::reset_caches();

        $html = (new \oersubplugins_settings())->output_html('');
        $this->assertStringContainsString(get_string('pluginname', 'oermod_resource'), $html);
        $this->assertStringContainsString(get_string('pluginname', 'oermod_folder'), $html);
        $this->assertStringContainsString('disable=resource&amp;type=mod', $html);
        $this->assertStringNotContainsString('enable=resource&amp;type=mod', str_replace('disable=', '', $html));
        $this->assertStringContainsString('enable=folder&amp;type=mod', $html);
        $this->assertStringNotContainsString('disable=folder', $html);
        $this->assertStringContainsString('sesskey=' . sesskey(), $html);
        $this->assertStringContainsString('uninstall=oermod_resource', $html);
    }

    /**
     * Test that a subplugin that is not installed yet, cannot be enabled.
     *
     * @return void
     */
    public function test_oersubplugins_settings_output_html_not_installed(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        unset_config('version', 'oermod_folder');
        \core_plugin_manager::reset_caches();

        $html = (new \oersubplugins_settings())->output_html('');
        $this->assertStringContainsString('<span class="error">folder</span>', $html);
        $this->assertStringNotContainsString('able=folder', $html);
        $this->assertStringContainsString('able=resource', $html);
    }

    /**
     * Setting values and the expected marker.
     *
     * @return array
     */
    public static function json_provider(): array {
        return [
            'Empty' => ['', false, false],
            'Only spaces' => ['  ', false, false],
            'Valid object' => ['{"a": "b"}', true, false],
            'Valid list' => ['[1, 2]', true, false],
            'Syntax error' => ['{"a": "b"', false, true],
            'Valid JSON, but not an array' => ['"text"', false, true],
        ];
    }

    /**
     * Test that the setting shows if the JSON is valid.
     *
     * @dataProvider json_provider
     * @param string $data
     * @param bool $valid
     * @param bool $error
     * @return void
     */
    public function test_json_setting_textarea(string $data, bool $valid, bool $error): void {
        $setting = new \local_oer_json_setting_textarea('local_oer/test', 'Name', 'Description', '');
        $html = $setting->output_html($data);
        $this->assertStringContainsString('</textarea>', $html);
        $this->assertSame($valid, str_contains($html, 'class="pathok"'));
        $this->assertSame($error, str_contains($html, 'class="patherror"'));
    }
}
