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

use local_oer\modules\element;
use local_oer\modules\elements;

/**
 * Class testmodule
 *
 * Subplugin module for unit tests. Allows testing external elements and failing releases without installing a subplugin.
 */
class testmodule implements \local_oer\modules\module {
    /**
     * Create an external element with the given value as identifier.
     *
     * @param string $value
     * @return element
     */
    public static function create_external_element(string $value = 'abc123'): element {
        $element = new element(self::class, element::OERTYPE_EXTERNAL);
        $element->set_identifier(identifier::compose('external', 'example.com', 'video', 'id', $value));
        $element->set_title('External ' . $value);
        $element->set_license('cc-4.0');
        $element->set_origin('testmodule', 'pluginname', 'local_oer');
        $element->set_source('https://example.com/' . $value);
        return $element;
    }

    /**
     * No elements are loaded.
     *
     * @param int $courseid Moodle courseid
     * @return elements
     */
    public function load_elements(int $courseid): elements {
        return new elements();
    }

    /**
     * No field is writable.
     *
     * @return array
     */
    public function writable_fields(): array {
        return [];
    }

    /**
     * Nothing to write.
     *
     * @param element $element
     * @return void
     */
    public function write_to_source(element $element): void {
    }

    /**
     * Only one licence is supported.
     *
     * @return array
     */
    public function supported_licences(): array {
        return ['cc-4.0'];
    }

    /**
     * No role is required.
     *
     * @return array
     */
    public function supported_roles(): array {
        return [
            ['Presenter', 'author', 'local_oer'],
            ['Publisher', 'publisher', 'local_oer'],
        ];
    }

    /**
     * The release of the element always fails.
     *
     * @param element $element
     * @return bool
     */
    public function set_element_to_release(element $element): bool {
        return false;
    }
}
