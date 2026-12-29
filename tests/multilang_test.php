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

use local_oer\helper\multilang;

/**
 * Class multilang_test
 *
 * @covers \local_oer\helper\multilang
 */
final class multilang_test extends \advanced_testcase {
    /**
     * Texts with mlang tags and the languages expected to be found.
     *
     * @return array
     */
    public static function mlang_text_provider(): array {
        return [
            'Empty text' => ['', []],
            'No tags' => ['Just a text', []],
            'Two languages' => ['{mlang en}Hello{mlang}{mlang de}Hallo{mlang}', ['en', 'de']],
            'Multiple languages in one tag' => ['{mlang en, de ,fr}Taxi{mlang}', ['en', 'de', 'fr']],
            'Other is handled as English' => ['{mlang other}Hello{mlang}{mlang de}Hallo{mlang}', ['en', 'de']],
            'Duplicates and upper case' => ['{mlang DE}a{mlang}{MLANG de}b{mlang}', ['de']],
            'Empty entry between commas' => ['{mlang en,,de}a{mlang}', ['en', 'de']],
        ];
    }

    /**
     * Test which languages are found in a text.
     *
     * @dataProvider mlang_text_provider
     * @param string $text
     * @param array $expected
     * @return void
     */
    public function test_extract_provided_languages(string $text, array $expected): void {
        $this->assertSame($expected, multilang::extract_provided_languages_in_text_via_filter_mlang2($text));
    }

    /**
     * User languages, available languages and the language that should be forced.
     *
     * @return array
     */
    public static function forced_language_provider(): array {
        return [
            'Language is available in the text' => ['fr', ['en', 'fr'], 'fr'],
            'Fallback to English' => ['fr', ['en', 'de'], 'en'],
            'German is always supported' => ['de', [], 'de'],
        ];
    }

    /**
     * Test that the language is forced during the callback only.
     *
     * @dataProvider forced_language_provider
     * @param string $lang
     * @param array $available
     * @param string $expected
     * @return void
     */
    public function test_with_forced_language(string $lang, array $available, string $expected): void {
        global $SESSION;
        $this->resetAfterTest();
        $callback = static function (): string {
            global $SESSION;
            return 'forced: ' . $SESSION->forcelang;
        };

        unset($SESSION->forcelang);
        $this->assertSame("forced: $expected", multilang::with_forced_language($lang, $available, $callback));
        $this->assertObjectNotHasProperty('forcelang', $SESSION);

        // An already forced language has to be restored.
        $SESSION->forcelang = 'it';
        $this->assertSame("forced: $expected", multilang::with_forced_language($lang, $available, $callback));
        $this->assertSame('it', $SESSION->forcelang);
    }

    /**
     * Test that the additional information is only added when the filter is available.
     *
     * @return void
     */
    public function test_apply_additional_info_mlang2(): void {
        $this->resetAfterTest();
        $result = multilang::apply_additional_info_mlang2('Base description');
        $this->assertStringStartsWith('Base description', $result);
        if (!array_key_exists('multilang2', \core_component::get_plugin_list('filter'))) {
            $this->assertSame('Base description', $result);
        }
    }
}
