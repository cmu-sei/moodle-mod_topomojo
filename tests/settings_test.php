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

namespace mod_topomojo;

/**
 * Unit tests for the site settings that feed the activity form.
 *
 * @package    mod_topomojo
 * @copyright  2026 Carnegie Mellon University
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversNothing]
final class settings_test extends \advanced_testcase {
    /**
     * A new activity starts with unlimited attempts, whatever Maximum Challenge Submissions is.
     */
    public function test_default_attempts_is_separate_from_maximum_challenge_submissions(): void {
        global $CFG, $PAGE;
        require_once($CFG->dirroot . '/course/modlib.php');
        require_once($CFG->dirroot . '/mod/topomojo/mod_form.php');
        $this->resetAfterTest();
        $this->setAdminUser();

        // Manual workspace entry, so that building the form makes no TopoMojo API calls.
        set_config('autocomplete', 2, 'topomojo');

        // The standard module form elements look the section up in the current course.
        $course = $this->getDataGenerator()->create_course();
        $PAGE->set_course($course);

        $this->assertSame('0', get_config('topomojo', 'defaultattempts'));

        set_config('maxattempts', 7, 'topomojo');
        $this->assertSame(0, $this->attempts_default_on_new_activity($course));

        set_config('defaultattempts', 3, 'topomojo');
        $this->assertSame(3, $this->attempts_default_on_new_activity($course));
    }

    /**
     * Builds the add-activity form and reads the value Attempts allowed starts at.
     *
     * @param \stdClass $course The course the activity would be added to.
     * @return int
     */
    private function attempts_default_on_new_activity(\stdClass $course): int {
        [$module, $context, $cw, $cm, $data] = prepare_new_moduleinfo_data($course, 'topomojo', 0);
        $form = new \mod_topomojo_mod_form($data, 0, $cm, $course);

        $property = new \ReflectionProperty(\moodleform::class, '_form');
        $mform = $property->getValue($form);
        return (int) $mform->getElement('attempts')->getValue();
    }
}
