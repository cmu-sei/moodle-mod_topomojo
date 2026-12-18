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

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/tablelib.php');

/**
 * The users table on the manage deployments page.
 *
 * A flexible_table, so it pages, sorts and filters by initials the way other Moodle user tables do. The rows
 * come from management_repository, not from SQL, because each row merges a user's enrolment, deployment
 * and attempt, so the page sorts, filters and slices them with the helpers below.
 *
 * @package    mod_topomojo
 * @copyright  2026 Carnegie Mellon University
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class manage_users_table extends \flexible_table {
    /** @var array Sortable column => the user record field it sorts by. */
    public const SORT_FIELDS = [
        'firstname' => 'firstname',
        'lastname' => 'lastname',
        'role' => 'roletext',
        'status' => 'attemptstate',
        'scheduledfor' => 'scheduledfor',
        'endtime' => 'attemptendtime',
    ];

    /** @var string[] Fields compared as numbers, not text. */
    private const NUMERIC_FIELDS = ['scheduledfor', 'attemptendtime'];

    /** @var array Attributes for the row being added, which manage.js reads. */
    private array $rowattributes = [];

    /**
     * Sets up the columns, headers, sorting and initials bars.
     *
     * @param \moodle_url $baseurl Page URL, including any role filter and page size.
     */
    public function __construct(\moodle_url $baseurl) {
        global $OUTPUT;

        parent::__construct('mod-topomojo-manage-users');

        $this->define_columns(['select', 'fullname', 'role', 'status', 'gamespace', 'scheduledfor', 'endtime', 'actions']);
        $this->define_headers([
            \html_writer::empty_tag('input', [
                'type' => 'checkbox',
                'id' => 'select-all-checkbox',
                'title' => get_string('select_all_help', 'topomojo'),
            ]),
            get_string('fullname'),
            get_string('role'),
            get_string('status', 'topomojo'),
            get_string('manage_gamespace', 'topomojo'),
            get_string('scheduledfor', 'topomojo'),
            get_string('end_time', 'topomojo'),
            get_string('actions'),
        ]);
        $this->define_help_for_headers([
            3 => new \help_icon('status', 'topomojo'),
        ]);

        $this->column_class('status', 'cell-status');
        $this->column_class('gamespace', 'cell-gamespace');
        $this->column_class('scheduledfor', 'cell-scheduled');
        $this->column_class('endtime', 'cell-end-time');
        $this->column_class('actions', 'cell-actions');

        $this->sortable(true, 'firstname', SORT_ASC);
        $this->no_sorting('select');
        $this->no_sorting('gamespace');
        $this->no_sorting('actions');
        $this->initialbars(true);

        $this->set_attribute('class', 'generaltable mod-topomojo-users-table mt-3');
        $this->define_baseurl($baseurl);
    }

    /**
     * Adds a row with attributes on its tr element.
     *
     * @param array $cells Cell HTML, one per column.
     * @param array $attributes Attribute name => value for the row.
     */
    public function add_user_row(array $cells, array $attributes): void {
        $this->rowattributes = $attributes;
        $this->add_data($cells);
        $this->rowattributes = [];
    }

    /**
     * Renders a row, adding the attributes passed to add_user_row().
     *
     * @param array|null $row Cell HTML, or null for a separator.
     * @param string $classname Row CSS class.
     * @return string
     */
    public function get_row_html($row, $classname = '') {
        $html = parent::get_row_html($row, $classname);
        if (!$this->rowattributes) {
            return $html;
        }

        $attributes = '';
        foreach ($this->rowattributes as $name => $value) {
            $attributes .= ' ' . $name . '="' . s($value) . '"';
        }
        return preg_replace('/^<tr\b/', '<tr' . $attributes, $html, 1);
    }

    /**
     * Keeps the users whose names start with the initials chosen in the initials bars.
     *
     * @param \stdClass[] $users Users with firstname and lastname.
     * @param string|null $firstinitial First name initial, or null or '' for any.
     * @param string|null $lastinitial Last name initial, or null or '' for any.
     * @return \stdClass[]
     */
    public static function filter_by_initials(array $users, ?string $firstinitial, ?string $lastinitial): array {
        $matches = function (?string $name, ?string $initial): bool {
            if ($initial === null || $initial === '') {
                return true;
            }
            $prefix = \core_text::substr((string) $name, 0, \core_text::strlen($initial));
            return \core_text::strtolower($prefix) === \core_text::strtolower($initial);
        };

        return array_values(array_filter(
            $users,
            fn($u) => $matches($u->firstname ?? '', $firstinitial) && $matches($u->lastname ?? '', $lastinitial)
        ));
    }

    /**
     * Sorts users by the table's sort columns, in order of priority.
     *
     * @param \stdClass[] $users Users to sort.
     * @param array $sortcolumns Column => SORT_ASC or SORT_DESC, as get_sort_columns() returns.
     * @return \stdClass[]
     */
    public static function sort_users(array $users, array $sortcolumns): array {
        $fields = [];
        foreach ($sortcolumns as $column => $order) {
            if (isset(self::SORT_FIELDS[$column])) {
                $fields[self::SORT_FIELDS[$column]] = $order;
            }
        }
        // Fall back to name order, and keep it as the tie-breaker.
        $fields += ['firstname' => SORT_ASC, 'lastname' => SORT_ASC];

        usort($users, function ($a, $b) use ($fields) {
            foreach ($fields as $field => $order) {
                if (in_array($field, self::NUMERIC_FIELDS, true)) {
                    $cmp = (int) ($a->$field ?? 0) <=> (int) ($b->$field ?? 0);
                } else {
                    $cmp = \core_text::strtolower((string) ($a->$field ?? '')) <=> \core_text::strtolower((string) ($b->$field ?? ''));
                }
                if ($cmp !== 0) {
                    return $order === SORT_DESC ? -$cmp : $cmp;
                }
            }
            return 0;
        });

        return $users;
    }
}
