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
 * @copyright  2022 Educational Technologies, Graz, University of Technology
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_oer;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/helper/testcourse.php');

/**
 * Testfile for the courseinfo and sync classes
 *
 * @covers \local_oer\zipper
 */
final class zipper_test extends \advanced_testcase {
    /**
     * Test if files are correctly added to one or multiple filepackages.
     *
     * TODO: test for multiple packages.
     *
     * @return void
     * @throws \coding_exception
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_separate_files_to_packages(): void {
        $this->resetAfterTest(true);
        $this->setAdminUser();
        // MDL-0 TODO: test is dependent from subplugin.
        set_config('enabledmodplugins', 'resource', 'local_oer');
        $helper = new testcourse();
        $course = $helper->generate_testcourse($this->getDataGenerator());
        $helper->sync_course_info($course->id);
        $zipper = new zipper();
        $snapshot = new snapshot($course->id);
        [$packages, $info] = $zipper->separate_files_to_packages($course->id, true);
        $this->assertTrue(empty($packages));
        $this->assertEquals(0, $info['general']['packages']);
        $this->assertEquals(0, $info['general']['fullsize']);
        $size = $helper->set_files_to($course->id, 3, true);
        $snapshot->create_snapshot_of_course_files(1);
        [$packages, $info] = $zipper->separate_files_to_packages($course->id, true);
        $this->assertEquals(1, count($packages), 'The amount of packages');
        $this->assertEquals(0, $info['general']['packages'], 'Packages start counting at 0, so 0 should be the correct value');
        $this->assertEquals($size, $info['general']['fullsize'], 'The package size should match the filesizes');

        // MDL-0 TODO: test package separation with lots of big files - look into the old unit test..
    }

    /**
     * Test if a file package is zipped and the zip file is in temp folder.
     *
     * @return void
     * @throws \coding_exception
     * @throws \dml_exception
     * @throws \moodle_exception
     */
    public function test_compress_file_package(): void {
        $this->resetAfterTest(true);
        $this->setAdminUser();
        // MDL-0 TODO: test is dependent from subplugin.
        set_config('enabledmodplugins', 'resource', 'local_oer');

        $helper = new testcourse();
        $course = $helper->generate_testcourse($this->getDataGenerator());
        $helper->sync_course_info($course->id);
        $size = $helper->set_files_to($course->id, 1, true);
        $zipper = new zipper();
        $snapshot = new snapshot($course->id);
        $snapshot->create_snapshot_of_course_files(1);
        [$packages, $info] = $zipper->separate_files_to_packages($course->id, true);
        $this->assertEquals(1, count($packages), 'The amount of packages, should be 1');
        $zipfile = $zipper->compress_file_package($course->id, reset($packages));
        $this->assertNotFalse($zipfile, 'Should be a path to a zipfile');
        $this->assertTrue(file_exists($zipfile), 'There should be a ZIP file in the temp directory');

        // MDL-0 TODO: add some variations?...
    }

    /**
     * Prepare a course with released files.
     *
     * @param string[] $contents Content of the files.
     * @return \stdClass
     */
    private function prepare_released_files(array $contents): \stdClass {
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('enabledmodplugins', 'resource', 'local_oer');
        $helper = new testcourse();
        $course = $this->getDataGenerator()->create_course();
        foreach ($contents as $content) {
            $helper->generate_resource($course, $this->getDataGenerator(), '', null, $content);
        }
        $helper->sync_course_info($course->id);
        $helper->set_files_to($course->id, count($contents), true);
        (new snapshot($course->id))->create_snapshot_of_course_files(1);
        return $course;
    }

    /**
     * Maximum package size and the expected file sizes of the packages.
     *
     * @return array
     */
    public static function package_size_provider(): array {
        return [
            'No limit' => [0, [240]],
            'Everything fits exactly' => [240, [240]],
            'Two packages, a third file is one byte too much' => [179, [120, 120]],
            'One package per file' => [60, [60, 60, 60, 60]],
        ];
    }

    /**
     * Test that the files are split in multiple packages.
     *
     * @dataProvider package_size_provider
     * @param int $maxsize
     * @param int[] $expected
     * @return void
     */
    public function test_separate_files_to_multiple_packages(int $maxsize, array $expected): void {
        $contents = [];
        foreach (['a', 'b', 'c', 'd'] as $char) {
            $contents[] = str_repeat($char, 60);
        }
        $course = $this->prepare_released_files($contents);
        set_config('zipperfilesize', $maxsize, 'local_oer');
        [$packages, $info] = (new zipper())->separate_files_to_packages($course->id);
        $this->assertCount(count($expected), $packages);
        $this->assertEquals(240, $info['general']['fullsize']);
        foreach ($expected as $key => $size) {
            $this->assertEquals($size, $info[$key]['filesize']);
            $this->assertEquals($size / 60, $info[$key]['files']);
            $this->assertCount($size / 60, $packages[$key]);
        }

        // The limit is ignored for a single package.
        [$packages] = (new zipper())->separate_files_to_packages($course->id, true);
        $this->assertCount(1, $packages);
    }

    /**
     * Test the content of the ZIP file, and that all temporary files are deleted.
     *
     * @return void
     */
    public function test_zip_content_and_cleanup(): void {
        global $DB;
        $course = $this->prepare_released_files(['content of the file']);
        $zipper = new zipper();
        $this->assertNull($zipper->compress_file_package($course->id, []), 'Nothing to compress');

        [$packages] = $zipper->separate_files_to_packages($course->id, true);
        $zipfile = $zipper->compress_file_package($course->id, $packages[0]);
        $snapshot = $DB->get_record('local_oer_snapshot', ['courseid' => $course->id]);
        $hash = sha1($snapshot->identifier);
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($zipfile));
        $this->assertEquals(2, $zip->numFiles);
        $this->assertSame('content of the file', $zip->getFromName($hash));
        $metadata = json_decode($zip->getFromName($hash . '.json'));
        $this->assertSame($snapshot->identifier, $metadata->identifier);
        $this->assertSame($snapshot->title, $metadata->title);
        $zip->close();

        $this->assertSame([basename($zipfile)], array_values(array_diff(scandir(dirname($zipfile)), ['.', '..'])));
        $zipper->delete_temp_folder($zipfile);
        $this->assertDirectoryDoesNotExist(dirname($zipfile));
    }

    /**
     * Test the download when nothing has been released in the course.
     *
     * @return void
     */
    public function test_download_zip_file_without_released_files(): void {
        $course = $this->prepare_released_files([]);
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage("Failed to zip elements for course $course->id");
        (new zipper())->download_zip_file($course->id);
    }
}
