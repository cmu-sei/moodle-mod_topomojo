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
     * A new activity starts with unlimited attempts, whatever Maximum Tries Per Question is.
     */
    public function test_default_attempts_is_separate_from_maximum_tries_per_question(): void {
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

        set_config('maxtries', 7, 'topomojo');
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

    /**
     * Editing an activity shows its saved limits, even above the current site cap and default.
     */
    public function test_editing_keeps_the_saved_limits(): void {
        global $CFG, $PAGE;
        require_once($CFG->dirroot . '/course/modlib.php');
        require_once($CFG->dirroot . '/mod/topomojo/mod_form.php');
        $this->resetAfterTest();
        $this->setAdminUser();

        set_config('autocomplete', 2, 'topomojo');
        set_config('defaultattempts', 0, 'topomojo');
        set_config('maxtries', 5, 'topomojo');

        $course = $this->getDataGenerator()->create_course();
        $PAGE->set_course($course);
        $topomojo = $this->getDataGenerator()->create_module(
            'topomojo',
            ['course' => $course->id, 'attempts' => 4, 'submissions' => 8]
        );

        $cm = get_coursemodule_from_instance('topomojo', $topomojo->id, $course->id, false, MUST_EXIST);
        [$cm, $context, $module, $data, $cw] = get_moduleinfo_data($cm, $course);
        $form = new \mod_topomojo_mod_form($data, $cw->section, $cm, $course);
        $form->set_data($data);
        // Loading an existing activity asks TopoMojo for its markdown, and no API is configured here.
        $this->resetDebugging();

        $property = new \ReflectionProperty(\moodleform::class, '_form');
        $mform = $property->getValue($form);

        $this->assertSame(4, (int) $mform->getElement('attempts')->getValue());

        $tries = $mform->getElement('submissions');
        $offered = array_map(fn($option) => (int) $option['attr']['value'], $tries->_options);
        $this->assertSame([0, 1, 2, 3, 4, 5, 8], $offered);
        $this->assertSame(['8'], array_map('strval', $tries->getValue()));
    }

    /**
     * Lab attempts allowed accepts only a whole number from 0 to 999999.
     */
    public function test_lab_attempts_must_be_a_whole_number(): void {
        global $CFG, $PAGE;
        require_once($CFG->dirroot . '/course/modlib.php');
        require_once($CFG->dirroot . '/mod/topomojo/mod_form.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('autocomplete', 2, 'topomojo');

        $course = $this->getDataGenerator()->create_course();
        $PAGE->set_course($course);
        $topomojo = $this->getDataGenerator()->create_module('topomojo', ['course' => $course->id]);
        $cm = get_coursemodule_from_instance('topomojo', $topomojo->id, $course->id, false, MUST_EXIST);
        [$cm, $context, $module, $data, $cw] = get_moduleinfo_data($cm, $course);

        // Go through a real submission: the form cleans each value by its type before validation
        // runs, so calling validation() directly would not show what an instructor's typo does.
        foreach (['-1', 'abc', '5x', '1.5', '', '1000000'] as $refused) {
            $this->assertNotEmpty($this->attempts_error_when_submitted($data, $cw, $cm, $course, $refused), "'$refused'");
        }
        foreach (['0', '3', '999999', ' 7 '] as $accepted) {
            $this->assertEmpty($this->attempts_error_when_submitted($data, $cw, $cm, $course, $accepted), "'$accepted'");
        }
    }

    /**
     * Submits the edit form with the given Lab attempts allowed value and returns that field's error.
     *
     * @param \stdClass $data The activity's current form data.
     * @param \stdClass $cw The course section record.
     * @param \stdClass $cm The course module record.
     * @param \stdClass $course The course.
     * @param string $attempts What the instructor typed.
     * @return string The validation error on the field, or an empty string.
     */
    private function attempts_error_when_submitted(
        \stdClass $data,
        \stdClass $cw,
        \stdClass $cm,
        \stdClass $course,
        string $attempts
    ): string {
        $submitted = [
            'attempts' => $attempts, 'name' => 'Lab', 'modulename' => 'topomojo', 'course' => $course->id,
            'instance' => $data->instance, 'coursemodule' => $cm->id, 'cmidnumber' => '', 'visible' => 1,
            'availabilityconditionsjson' => json_encode(\core_availability\tree::get_root_json([])),
            'preferredbehaviour' => 'deferredfeedback', 'workspaceid' => $data->workspaceid, 'variant' => 1,
        ];
        \mod_topomojo_mod_form::mock_submit($submitted, [], 'post', 'mod_topomojo_mod_form');
        $form = new \mod_topomojo_mod_form($data, $cw->section, $cm, $course);
        $form->is_validated();
        // Building the edit form for an existing activity asks TopoMojo for the workspace's variants,
        // and no API is configured here.
        $this->resetDebugging();

        $property = new \ReflectionProperty(\moodleform::class, '_form');
        return (string) $property->getValue($form)->getElementError('attempts');
    }
}
