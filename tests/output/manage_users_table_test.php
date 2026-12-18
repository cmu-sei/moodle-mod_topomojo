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

namespace mod_topomojo\output;

/**
 * Tests for the manage deployments users table.
 *
 * @package    mod_topomojo
 * @copyright  2026 Carnegie Mellon University
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(manage_users_table::class)]
final class manage_users_table_test extends \advanced_testcase {
    /**
     * Build user rows as management_repository returns them.
     *
     * @return \stdClass[]
     */
    private function users(): array {
        return [
            (object) ['userid' => 1, 'firstname' => 'bob', 'lastname' => 'Young', 'roletext' => 'Student',
                'attemptstate' => 'inprogress', 'scheduledfor' => 0, 'attemptendtime' => 300],
            (object) ['userid' => 2, 'firstname' => 'Alice', 'lastname' => 'Zane', 'roletext' => 'Teacher',
                'attemptstate' => 'finished', 'scheduledfor' => 900, 'attemptendtime' => 100],
            (object) ['userid' => 3, 'firstname' => 'Alice', 'lastname' => 'Adams', 'roletext' => 'Student',
                'attemptstate' => null, 'scheduledfor' => null, 'attemptendtime' => 2000],
        ];
    }

    /**
     * Test sorting by name ignores case and breaks ties on last name.
     */
    public function test_sort_users_by_first_name(): void {
        $sorted = manage_users_table::sort_users($this->users(), ['firstname' => SORT_ASC]);
        $this->assertSame([3, 2, 1], array_column($sorted, 'userid'));
    }

    /**
     * Test the time columns sort as numbers, with no time first.
     */
    public function test_sort_users_by_end_time_descending(): void {
        $sorted = manage_users_table::sort_users($this->users(), ['endtime' => SORT_DESC]);
        $this->assertSame([3, 1, 2], array_column($sorted, 'userid'));

        $sorted = manage_users_table::sort_users($this->users(), ['scheduledfor' => SORT_ASC]);
        $this->assertSame([3, 1, 2], array_column($sorted, 'userid'));
    }

    /**
     * Test the role and status columns sort by their display fields.
     */
    public function test_sort_users_by_role_then_name(): void {
        $sorted = manage_users_table::sort_users($this->users(), ['role' => SORT_DESC]);
        $this->assertSame([2, 3, 1], array_column($sorted, 'userid'));
    }

    /**
     * Test an unknown sort column falls back to name order.
     */
    public function test_sort_users_ignores_unknown_columns(): void {
        $sorted = manage_users_table::sort_users($this->users(), ['actions' => SORT_DESC]);
        $this->assertSame([3, 2, 1], array_column($sorted, 'userid'));
    }

    /**
     * Test the initials bars filter on first and last name, ignoring case.
     */
    public function test_filter_by_initials(): void {
        $users = $this->users();
        $this->assertSame([1, 2, 3], array_column(manage_users_table::filter_by_initials($users, null, ''), 'userid'));
        $this->assertSame([2, 3], array_column(manage_users_table::filter_by_initials($users, 'A', null), 'userid'));
        $this->assertSame([1], array_column(manage_users_table::filter_by_initials($users, 'B', null), 'userid'));
        $this->assertSame([3], array_column(manage_users_table::filter_by_initials($users, 'a', 'A'), 'userid'));
        $this->assertSame([], manage_users_table::filter_by_initials($users, 'C', null));
    }

    /**
     * Test rows carry the attributes and cell classes manage.js finds them by.
     */
    public function test_rows_carry_the_attributes_manage_js_reads(): void {
        global $PAGE;
        $this->resetAfterTest();
        $PAGE->set_url('/mod/topomojo/manage.php', ['id' => 1]);

        $table = new manage_users_table(new \moodle_url('/mod/topomojo/manage.php', ['id' => 1]));
        $table->setup();
        $table->pagesize(20, 1);

        ob_start();
        $table->add_user_row(
            ['<input type="checkbox" class="user-checkbox" value="7">', 'Ann Lee', 'Student', 'Ready', 'gs-1', '-', '-', ''],
            ['data-userid' => 7, 'data-status' => 'ready"x$1']
        );
        $table->finish_output();
        $html = ob_get_clean();

        $this->assertMatchesRegularExpression('/<tr data-userid="7" data-status="ready&quot;x\$1"[^>]*>/', $html);
        $this->assertStringContainsString('id="select-all-checkbox"', $html);
        foreach (['cell-status', 'cell-gamespace', 'cell-scheduled', 'cell-end-time', 'cell-actions'] as $class) {
            $this->assertMatchesRegularExpression('/<td[^>]*class="[^"]*\b' . $class . '\b/', $html, $class);
        }
    }
}
