<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Tests for how the management repository formats a user state.
 *
 * @package    mod_topomojo
 * @copyright  2024 Carnegie Mellon University
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_topomojo\local\bulkdeploy;

defined('MOODLE_INTERNAL') || die();

/**
 * Tests for how the management repository formats a user's state.
 */
#[\PHPUnit\Framework\Attributes\CoversMethod(\mod_topomojo\local\bulkdeploy\management_repository::class, 'format_user_state')]
final class management_repository_format_state_test extends \advanced_testcase {
    public function test_no_deploy_no_attempt_returns_none(): void {
        $this->resetAfterTest();
        $repo = new management_repository();

        $row = (object) [
            'userid' => 1,
            'attemptid' => null,
            'attemptstate' => null,
            'attemptgamespaceid' => null,
            'attempttimestart' => null,
            'attemptendtime' => null,
            'deploystatus' => null,
            'deploygamespaceid' => null,
            'deployerror' => null,
            'scheduledfor' => null,
        ];
        $state = $repo->format_user_state($row);

        $this->assertSame('None', $state['status_label']);
        $this->assertSame('none', $state['status_class']);
        $this->assertSame('─', $state['gamespace_text']);
        $this->assertSame('─', $state['scheduled_text']);
        $this->assertNull($state['tooltip_html']);
        $this->assertSame('─', $state['action_html']);
    }

    public function test_scheduled_pending_in_future_shows_scheduled(): void {
        $this->resetAfterTest();
        $repo = new management_repository();

        $futurets = time() + 3600;
        $row = (object) [
            'userid' => 1,
            'attemptid' => null,
            'attemptstate' => null,
            'attemptgamespaceid' => null,
            'attempttimestart' => null,
            'attemptendtime' => null,
            'deploystatus' => 'pending',
            'deploygamespaceid' => null,
            'deployerror' => null,
            'scheduledfor' => $futurets,
        ];
        $state = $repo->format_user_state($row);

        $this->assertSame('Scheduled', $state['status_label']);
        $this->assertSame('scheduled', $state['status_class']);
        $expected = userdate($futurets, get_string('strftimedatetime', 'langconfig'));
        $this->assertSame($expected, $state['scheduled_text']);
    }

    public function test_pending_deploy_overrides_attempt_state(): void {
        $this->resetAfterTest();
        $repo = new management_repository();

        $row = (object) [
            'userid' => 1,
            'attemptid' => 99,
            'attemptstate' => 'inprogress',
            'attemptgamespaceid' => 'gs-attempt',
            'attempttimestart' => time() - 100,
            'attemptendtime' => time() + 100,
            'deploystatus' => 'pending',
            'deploygamespaceid' => 'gs-deploy',
            'deployerror' => null,
            'scheduledfor' => null,
        ];
        $state = $repo->format_user_state($row);

        $this->assertSame('Pending', $state['status_label']);
        $this->assertSame('pending', $state['status_class']);
        $this->assertSame('gs-deploy', $state['gamespace_text']);
    }

    public function test_launched_deploy_overrides_attempt_state(): void {
        $this->resetAfterTest();
        $repo = new management_repository();

        $row = (object) [
            'userid' => 1,
            'attemptid' => 99,
            'attemptstate' => 'inprogress',
            'attemptgamespaceid' => 'gs-attempt',
            'attempttimestart' => null,
            'attemptendtime' => null,
            'deploystatus' => 'launched',
            'deploygamespaceid' => 'gs-deploy',
            'deployerror' => null,
            'scheduledfor' => null,
        ];
        $state = $repo->format_user_state($row);

        $this->assertSame('Launched', $state['status_label']);
        $this->assertSame('launched', $state['status_class']);
    }

    public function test_attempt_state_active_with_times_renders_tooltip(): void {
        $this->resetAfterTest();
        $repo = new management_repository();

        $start = 1700000000;
        $end = 1700003600;
        $row = (object) [
            'userid' => 1,
            'attemptid' => 7,
            'attemptstate' => 'inprogress',
            'attemptgamespaceid' => 'gs-attempt',
            'attempttimestart' => $start,
            'attemptendtime' => $end,
            'deploystatus' => null,
            'deploygamespaceid' => null,
            'deployerror' => null,
            'scheduledfor' => null,
        ];
        $state = $repo->format_user_state($row);

        $this->assertSame('In Progress', $state['status_label']);
        $this->assertNotNull($state['tooltip_html']);
        $this->assertStringStartsWith('In Progress <a ', $state['tooltip_html']);
        $this->assertStringContainsString('data-bs-toggle="popover"', $state['tooltip_html']);
        $datefmt = get_string('strftimedatetime', 'langconfig');
        $this->assertStringContainsString(
            s(get_string('status_started_at', 'topomojo', userdate($start, $datefmt))),
            $state['tooltip_html']
        );
    }

    public function test_attempt_state_finished_no_tooltip(): void {
        $this->resetAfterTest();
        $repo = new management_repository();

        $row = (object) [
            'userid' => 1,
            'attemptid' => 7,
            'attemptstate' => 'finished',
            'attemptgamespaceid' => 'gs',
            'attempttimestart' => null,
            'attemptendtime' => null,
            'deploystatus' => null,
            'deploygamespaceid' => null,
            'deployerror' => null,
            'scheduledfor' => null,
        ];
        $state = $repo->format_user_state($row);

        $this->assertSame('Finished', $state['status_label']);
        $this->assertSame('finished', $state['status_class']);
        $this->assertNull($state['tooltip_html']);
    }

    public function test_attempt_state_finished_with_times_renders_tooltip(): void {
        $this->resetAfterTest();
        $repo = new management_repository();

        $start = 1700000000;
        $end = 1700003600;
        $row = (object) [
            'userid' => 1,
            'attemptid' => 7,
            'attemptstate' => 'finished',
            'attemptgamespaceid' => 'gs',
            'attempttimestart' => $start,
            'attemptendtime' => $end,
            'deploystatus' => null,
            'deploygamespaceid' => null,
            'deployerror' => null,
            'scheduledfor' => null,
        ];
        $state = $repo->format_user_state($row);

        $this->assertSame('Finished', $state['status_label']);
        $this->assertNotNull($state['tooltip_html']);
        $this->assertStringStartsWith('Finished <a ', $state['tooltip_html']);
        $this->assertStringContainsString('data-bs-toggle="popover"', $state['tooltip_html']);
        $datefmt = get_string('strftimedatetime', 'langconfig');
        $this->assertStringContainsString(
            s(get_string('status_started_at', 'topomojo', userdate($start, $datefmt))),
            $state['tooltip_html']
        );
        $this->assertStringContainsString(
            s(get_string('status_ended_at', 'topomojo', userdate($end, $datefmt))),
            $state['tooltip_html']
        );
    }

    public function test_failed_deploy_renders_error_tooltip(): void {
        $this->resetAfterTest();
        $repo = new management_repository();

        $row = (object) [
            'userid' => 1,
            'attemptid' => null,
            'attemptstate' => null,
            'attemptgamespaceid' => null,
            'attempttimestart' => null,
            'attemptendtime' => null,
            'deploystatus' => 'failed',
            'deploygamespaceid' => null,
            'deployerror' => 'Topomojo unreachable: HTTP 502',
            'scheduledfor' => null,
        ];
        $state = $repo->format_user_state($row);

        $this->assertSame('Failed', $state['status_label']);
        $this->assertNotNull($state['tooltip_html']);
        $this->assertStringStartsWith('Failed <a ', $state['tooltip_html']);
        $this->assertStringContainsString('data-bs-toggle="popover"', $state['tooltip_html']);
        $this->assertStringContainsString('Topomojo unreachable: HTTP 502', $state['tooltip_html']);
    }

    public function test_other_deploy_status_falls_through(): void {
        $this->resetAfterTest();
        $repo = new management_repository();

        $row = (object) [
            'userid' => 1,
            'attemptid' => null,
            'attemptstate' => null,
            'attemptgamespaceid' => null,
            'attempttimestart' => null,
            'attemptendtime' => null,
            'deploystatus' => 'cancelled',
            'deploygamespaceid' => null,
            'deployerror' => null,
            'scheduledfor' => null,
        ];
        $state = $repo->format_user_state($row);

        $this->assertSame('Cancelled', $state['status_label']);
        $this->assertSame('cancelled', $state['status_class']);
    }

    public function test_ready_deploy_status_falls_through(): void {
        $this->resetAfterTest();
        $repo = new management_repository();

        $row = (object) [
            'userid' => 1,
            'attemptid' => null,
            'attemptstate' => null,
            'attemptgamespaceid' => null,
            'attempttimestart' => null,
            'attemptendtime' => null,
            'deploystatus' => 'ready',
            'deploygamespaceid' => 'gs-ready',
            'deployerror' => null,
            'scheduledfor' => null,
        ];
        $state = $repo->format_user_state($row);

        $this->assertSame('Ready', $state['status_label']);
        $this->assertSame('ready', $state['status_class']);
        $this->assertSame('gs-ready', $state['gamespace_text']);
        $this->assertNull($state['tooltip_html']);
    }

    public function test_active_attempt_with_questions_links_to_viewattempt(): void {
        $this->resetAfterTest();
        $repo = new management_repository();
        $row = (object) [
            'userid' => 1,
            'attemptid' => 42,
            'attemptstate' => 'inprogress',
            'attemptgamespaceid' => null,
            'attempttimestart' => null,
            'attemptendtime' => null,
            'deploystatus' => null,
            'deploygamespaceid' => null,
            'deployerror' => null,
            'scheduledfor' => null,
        ];

        $state = $repo->format_user_state($row, true);

        // Every attempt state routes the instructor to viewattempt.php, not challenge.php: see
        // "Fix gamespace isolation for activities sharing the same workspace" (#67).
        $this->assertStringContainsString('viewattempt.php', $state['action_html']);
        $this->assertStringContainsString('a=42', $state['action_html']);
        $this->assertStringContainsString('action=view', $state['action_html']);
        $this->assertStringContainsString('btn-outline-primary', $state['action_html']);
    }

    public function test_finished_attempt_with_questions_links_to_viewattempt(): void {
        $this->resetAfterTest();
        $repo = new management_repository();
        $row = (object) [
            'userid' => 1,
            'attemptid' => 42,
            'attemptstate' => 'finished',
            'attemptgamespaceid' => null,
            'attempttimestart' => null,
            'attemptendtime' => null,
            'deploystatus' => null,
            'deploygamespaceid' => null,
            'deployerror' => null,
            'scheduledfor' => null,
        ];

        $state = $repo->format_user_state($row, true);

        $this->assertStringContainsString('viewattempt.php', $state['action_html']);
        $this->assertStringContainsString('a=42', $state['action_html']);
        $this->assertStringContainsString('action=view', $state['action_html']);
    }

    public function test_attempt_without_questions_returns_dash(): void {
        $this->resetAfterTest();
        $repo = new management_repository();
        $row = (object) [
            'userid' => 1,
            'attemptid' => 42,
            'attemptstate' => 'inprogress',
            'attemptgamespaceid' => null,
            'attempttimestart' => null,
            'attemptendtime' => null,
            'deploystatus' => null,
            'deploygamespaceid' => null,
            'deployerror' => null,
            'scheduledfor' => null,
        ];

        $state = $repo->format_user_state($row, false);

        $this->assertSame('─', $state['action_html']);
    }

    public function test_no_attempt_returns_dash(): void {
        $this->resetAfterTest();
        $repo = new management_repository();
        $row = (object) [
            'userid' => 1,
            'attemptid' => null,
            'attemptstate' => null,
            'attemptgamespaceid' => null,
            'attempttimestart' => null,
            'attemptendtime' => null,
            'deploystatus' => 'failed',
            'deploygamespaceid' => null,
            'deployerror' => 'oops',
            'scheduledfor' => null,
        ];

        $state = $repo->format_user_state($row, false);

        $this->assertSame('─', $state['action_html']);
    }

    public function test_failed_403_explains_the_account_requirement(): void {
        $this->resetAfterTest();
        $repo = new management_repository();

        $row = (object) [
            'userid' => 1,
            'attemptid' => null,
            'attemptstate' => null,
            'attemptgamespaceid' => null,
            'attempttimestart' => null,
            'attemptendtime' => null,
            'deploystatus' => 'failed',
            'deploygamespaceid' => null,
            'deployerror' => 'HTTP 403: ',
            'scheduledfor' => null,
        ];
        $state = $repo->format_user_state($row);

        $this->assertSame('Failed', $state['status_label']);
        $expected = s('HTTP 403: ' . get_string('deployforbidden', 'topomojo'));
        $this->assertStringContainsString('data-bs-content="' . $expected . '"', $state['tooltip_html']);
    }

    public function test_failed_other_error_is_shown_as_recorded(): void {
        $this->resetAfterTest();
        $repo = new management_repository();

        $row = (object) [
            'userid' => 1,
            'attemptid' => null,
            'attemptstate' => null,
            'attemptgamespaceid' => null,
            'attempttimestart' => null,
            'attemptendtime' => null,
            'deploystatus' => 'failed',
            'deploygamespaceid' => null,
            'deployerror' => 'HTTP 500: internal error',
            'scheduledfor' => null,
        ];
        $state = $repo->format_user_state($row);

        $this->assertStringContainsString('data-bs-content="HTTP 500: internal error"', $state['tooltip_html']);
        $this->assertStringNotContainsString(get_string('deployforbidden', 'topomojo'), $state['tooltip_html']);
    }
}
