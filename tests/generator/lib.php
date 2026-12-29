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
 * Data generator for PHPUnit and Behat tests.
 *
 * @package    local_oer
 * @author     Christian Ortner <christian.ortner@tugraz.at>
 * @copyright  2026 Educational Technologies, Graz, University of Technology
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_oer\filelist;
use local_oer\helper\snapshothelper;
use local_oer\identifier;
use local_oer\logger;
use local_oer\metadata\courseinfo;
use local_oer\metadata\courseinfo_sync;
use local_oer\modules\element;
use local_oer\userlist\userlist;

/**
 * Class local_oer_generator
 */
class local_oer_generator extends component_generator_base {
    /**
     * Names of the release states.
     */
    const STATES = ['none' => 0, 'release' => 1, 'ignore' => 2];

    /**
     * Store the metadata of a file.
     *
     * The file has to exist in the course, for example created with the generator of mod_resource.
     * Per default the file does not fulfil the requirements for a release.
     *
     * @param array $data Required: courseid and file (filename).
     *                    Optional: state (none, release or ignore), author ("Firstname Lastname") and all fields of the table.
     * @return stdClass Record of local_oer_elements
     */
    public function create_element(array $data): stdClass {
        global $DB;
        $this->sync_course_metadata($data['courseid']);
        $identifier = $this->find_identifier($data['courseid'], $data['file']);
        $record = (object) ($this->prepare_metadata($data) + [
            'identifier' => $identifier,
            'type' => element::OERTYPE_MOODLEFILE,
            'title' => $data['file'],
            'description' => '',
            'context' => 1,
            'license' => 'allrightsreserved',
            'persons' => '',
            'tags' => '',
            'language' => 'en',
            'resourcetype' => 0,
            'releasestate' => self::STATES[$data['state'] ?? 'none'],
        ] + $this->get_timestamps());
        $record->id = $DB->insert_record('local_oer_elements', $record);
        return $record;
    }

    /**
     * Store the preferences of a course.
     *
     * @param array $data Required: courseid. Optional: ignore (0 or 1), author and all fields of the table.
     * @return stdClass Record of local_oer_preference
     */
    public function create_preference(array $data): stdClass {
        global $DB;
        $record = (object) ($this->prepare_metadata($data) + $this->get_timestamps());
        $record->state = empty($data['ignore']) ? null : self::STATES['ignore'];
        $record->id = $DB->insert_record('local_oer_preference', $record);
        return $record;
    }

    /**
     * Add a user to the list of allowed or blocked users.
     *
     * Which of the lists is used by the plugin depends on the setting local_oer/allowedlist.
     *
     * @param array $data Required: userid. Optional: type (allow or disallow)
     * @return stdClass Record of local_oer_userlist
     */
    public function create_listed_user(array $data): stdClass {
        global $DB;
        $record = (object) ($data + ['type' => userlist::TYPE_A] + $this->get_timestamps());
        $record->id = $DB->insert_record('local_oer_userlist', $record);
        return $record;
    }

    /**
     * Add metadata of an external course to a Moodle course.
     *
     * The metadata of the Moodle course itself is synchronised too.
     *
     * @param array $data Required: courseid, coursecode and coursename. Optional: all fields of the table.
     * @return stdClass Record of local_oer_courseinfo
     */
    public function create_external_course(array $data): stdClass {
        global $DB;
        $this->sync_course_metadata($data['courseid']);
        $record = courseinfo::get_default_metadata_object($data['courseid']);
        foreach ($data as $field => $value) {
            $record->$field = $value;
        }
        $record->id = $DB->insert_record('local_oer_courseinfo', $record);
        return $record;
    }

    /**
     * Release all files marked for release in a course.
     *
     * @param array $data Required: courseid
     * @return void
     */
    public function create_release(array $data): void {
        $this->sync_course_metadata($data['courseid']);
        snapshothelper::create_snapshots_of_all_active_courses();
    }

    /**
     * Add an entry to the log.
     *
     * @param array $data Required: courseid and message. Optional: type and component
     * @return void
     */
    public function create_log_entry(array $data): void {
        logger::add($data['courseid'], $data['type'] ?? logger::LOGERROR, $data['message'], $data['component'] ?? 'local_oer');
    }

    /**
     * Create the metadata of the Moodle course when it does not exist yet.
     *
     * The plugin does this when a user opens the main page. Files cannot be released without it.
     *
     * @param int $courseid Moodle course id
     * @return void
     */
    private function sync_course_metadata(int $courseid): void {
        global $DB;
        if (!$DB->record_exists('local_oer_courseinfo', ['courseid' => $courseid])) {
            (new courseinfo_sync())->sync_course($courseid);
        }
    }

    /**
     * Get the identifier of a file in the course.
     *
     * @param int $courseid Moodle course id
     * @param string $filename Name of the file
     * @return string
     */
    private function find_identifier(int $courseid, string $filename): string {
        foreach (filelist::get_course_files($courseid) as $element) {
            foreach ($element->get_storedfiles() as $file) {
                if ($file->get_filename() === $filename) {
                    $identifier = $element->get_identifier();
                    identifier::strict_validate($identifier);
                    return $identifier;
                }
            }
        }
        throw new coding_exception("The file '$filename' does not exist in the course.");
    }

    /**
     * Replace the fields that only exist for a better readability of the tests.
     *
     * @param array $data
     * @return array
     */
    private function prepare_metadata(array $data): array {
        if (!empty($data['author'])) {
            [$firstname, $lastname] = explode(' ', $data['author'], 2);
            $person = ['role' => 'Author', 'firstname' => $firstname, 'lastname' => $lastname];
            $data['persons'] = json_encode(['persons' => [$person]]);
        }
        unset($data['author'], $data['file'], $data['state'], $data['ignore']);
        return $data;
    }

    /**
     * Get the default values for the fields all tables have.
     *
     * @return array
     */
    private function get_timestamps(): array {
        global $USER;
        return ['usermodified' => $USER->id, 'timecreated' => time(), 'timemodified' => time()];
    }
}
