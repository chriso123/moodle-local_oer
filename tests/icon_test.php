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

/**
 * Class icon_test
 *
 * @covers \local_oer\icon
 */
final class icon_test extends \advanced_testcase {
    /**
     * Test that icons for mimetypes are loaded.
     *
     * @return void
     */
    public function test_prepare_file_icon_renderer(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        [$icons, $renderer] = icon::prepare_file_icon_renderer($course->id);
        $this->assertInstanceOf(\core_renderer::class, $renderer);
        $this->assertSame('pdf', $icons['application/pdf']);
        $this->assertSame('text', $icons['text/plain']);
    }

    /**
     * Mimetypes and the icon that has to be used.
     *
     * @return array
     */
    public static function mimetype_provider(): array {
        return [
            'Known mimetype' => ['application/pdf', 'f/pdf'],
            'No mimetype is handled as text' => ['', 'f/text'],
            'Unknown mimetype' => ['application/x-does-not-exist', 'f/unknown'],
        ];
    }

    /**
     * Test that an icon url is returned for a mimetype.
     *
     * @dataProvider mimetype_provider
     * @param string $mimetype
     * @param string $expected
     * @return void
     */
    public function test_select_file_icon(string $mimetype, string $expected): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        [$icons, $renderer] = icon::prepare_file_icon_renderer($course->id);
        $url = icon::select_file_icon($mimetype, $renderer, $icons);
        $this->assertStringStartsWith('http', $url);
        $this->assertStringContainsString($expected, urldecode($url));
    }
}
