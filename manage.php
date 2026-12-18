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
 * Manage deployments page for a TopoMojo activity.
 *
 * @package    mod_topomojo
 * @copyright  2024 Carnegie Mellon University
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/mod/topomojo/locallib.php');
require_once($CFG->libdir . '/tablelib.php');

use mod_topomojo\local\bulkdeploy\job_repository;
use mod_topomojo\local\bulkdeploy\management_repository;
use mod_topomojo\output\manage_users_table;

$cmid = required_param('id', PARAM_INT);
$rolefilter = optional_param_array('rolefilter', [], PARAM_INT);
$defaultperpage = (int) get_config('moodlecourse', 'participantsperpage') ?: 20;
$perpage = optional_param('perpage', $defaultperpage, PARAM_INT);
if ($perpage < 1) {
    $perpage = $defaultperpage;
}
$perpage = min($perpage, TABLE_SHOW_ALL_PAGE_SIZE);

[$course, $cm] = get_course_and_cm_from_cmid($cmid, 'topomojo');
require_login($course, false, $cm);

$context = context_module::instance($cm->id);
require_capability('mod/topomojo:bulkdeploy', $context);

$topomojo = $DB->get_record('topomojo', ['id' => $cm->instance], '*', MUST_EXIST);

$PAGE->set_url('/mod/topomojo/manage.php', ['id' => $cmid]);
$PAGE->set_context($context);
$PAGE->set_title(get_string('manage_pageheading', 'topomojo'));
$PAGE->set_heading(format_string($course->fullname));

$PAGE->requires->js_call_amd('mod_topomojo/manage', 'init', [$cmid, sesskey()]);

$manrepo = new management_repository();
$users = $manrepo->get_enrolled_users_with_state($topomojo->id, $course->id, $rolefilter);

// Note: Expired gamespaces are detected by the cleanup_gamespaces scheduled task.

$coursecontext = context_course::instance($course->id);
$userroles = [];
foreach ($users as $u) {
    $roles = get_user_roles($coursecontext, $u->userid);
    $rolenames = [];
    foreach ($roles as $role) {
        $rolenames[] = role_get_name($role, $coursecontext);
    }
    $userroles[$u->userid] = implode(', ', $rolenames);
    $u->roletext = $userroles[$u->userid];
}

$baseparams = ['id' => $cmid, 'perpage' => $perpage];
if ($rolefilter) {
    $baseparams['rolefilter'] = $rolefilter;
}
$table = new manage_users_table(new moodle_url('/mod/topomojo/manage.php', $baseparams));
$table->setup();
$tableusers = manage_users_table::sort_users(
    manage_users_table::filter_by_initials($users, $table->get_initial_first(), $table->get_initial_last()),
    $table->get_sort_columns()
);
// No larger than the user count: flexible_table pads the last page with empty rows up to the page
// size, which for "Show all" would be thousands of hidden rows.
$table->pagesize(min($perpage, max(1, count($tableusers))), count($tableusers));
$pageusers = array_slice($tableusers, $table->get_page_start(), $table->get_page_size());

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('manage_pageheading', 'topomojo'));

// Check for active deployments and compute progress summary.
$hasactivedeploys = false;
foreach ($users as $u) {
    $isscheduled = !empty($u->scheduledfor) && (int) $u->scheduledfor > time();
    if (in_array($u->deploystatus, ['pending', 'launched']) && !$isscheduled) {
        $hasactivedeploys = true;
        break;
    }
}

$summaryready = 0;
$summarytotal = 0;
if ($hasactivedeploys) {
    $activejobs = $manrepo->get_active_jobs($topomojo->id);
    foreach ($activejobs as $job) {
        $progress = $manrepo->get_job_progress($job->id);
        $summaryready += (int) $progress->ready;
        $summarytotal += (int) $job->totalusers;
    }
}

$adhocurl = new moodle_url('/admin/tool/task/adhoctasks.php', [
    'classname' => '\\mod_topomojo\\task\\bulkdeploy_run',
]);
$linkhtml = html_writer::link(
    $adhocurl,
    get_string('manage_deploy_running_link', 'topomojo'),
    ['target' => '_blank']
);
$progresshtml = html_writer::span((string) $summaryready, 'deploy-summary-ready')
    . '/'
    . html_writer::span((string) $summarytotal, 'deploy-summary-total');
$summaryhtml = get_string(
    'manage_deploy_running_summary',
    'topomojo',
    (object) ['progress' => $progresshtml, 'link' => $linkhtml]
);

$notifstyle = $hasactivedeploys ? '' : 'display:none;';
echo html_writer::start_div('alert alert-info', [
    'id' => 'deploy-notification',
    'role' => 'alert',
    'style' => $notifstyle,
]);
echo $summaryhtml;
echo html_writer::end_div();

$roleopts = [0 => get_string('bulkdeploy_rolefilter_all', 'topomojo')];
foreach (get_roles_used_in_context($context) as $role) {
    $roleopts[$role->id] = role_get_name($role, $context);
}

echo html_writer::start_div('mod-topomojo-manage mt-3');

echo html_writer::start_tag('form', ['method' => 'get', 'action' => $PAGE->url, 'class' => 'mb-3']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'id', 'value' => $cmid]);
echo html_writer::tag('label', 'Role Filter: ', ['for' => 'rolefilter']);
echo html_writer::select($roleopts, 'rolefilter[]', $rolefilter, false, ['multiple' => 'multiple', 'size' => count($roleopts), 'style' => 'width: 200px;']);
echo ' ';
echo html_writer::tag('button', 'Filter', ['type' => 'submit', 'class' => 'btn btn-secondary']);
echo html_writer::end_tag('form');

$maxbatchsize = get_config('topomojo', 'bulkdeploy_batchsize') ?: 5;

echo html_writer::start_div('bulk-actions d-flex flex-wrap gap-2 mb-3');
echo html_writer::tag('button', get_string('select_all', 'topomojo'), [
    'id' => 'select-all-btn',
    'class' => 'btn btn-sm btn-secondary',
    'type' => 'button',
    'title' => get_string('select_all_help', 'topomojo'),
]);
echo ' ';
echo html_writer::tag('button', get_string('deselect_all', 'topomojo'), [
    'id' => 'deselect-all-btn',
    'class' => 'btn btn-sm btn-secondary',
    'type' => 'button',
    'title' => get_string('deselect_all_help', 'topomojo'),
]);
echo ' ';
echo html_writer::tag('button', get_string('deploy_selected_now', 'topomojo'), [
    'id' => 'deploy-selected-btn',
    'class' => 'btn btn-success',
    'type' => 'button',
    'disabled' => 'disabled',
    'title' => get_string('deploy_selected_help', 'topomojo'),
]);
echo ' ';
echo html_writer::tag('button', get_string('schedule_selected', 'topomojo'), [
    'id' => 'schedule-selected-btn',
    'class' => 'btn btn-primary',
    'type' => 'button',
    'disabled' => 'disabled',
    'title' => get_string('schedule_selected_help', 'topomojo'),
]);
echo ' ';
echo html_writer::tag('button', get_string('cancel_selected', 'topomojo'), [
    'id' => 'cancel-selected-btn',
    'class' => 'btn btn-warning',
    'type' => 'button',
    'disabled' => 'disabled',
    'title' => get_string('cancel_selected_help', 'topomojo'),
]);
echo ' ';
echo html_writer::tag('button', get_string('end_selected', 'topomojo'), [
    'id' => 'end-selected-btn',
    'class' => 'btn btn-danger',
    'type' => 'button',
    'disabled' => 'disabled',
    'title' => get_string('end_selected_help', 'topomojo'),
]);
echo ' ';
echo html_writer::tag('button', get_string('extend_selected', 'topomojo'), [
    'id' => 'extend-selected-btn',
    'class' => 'btn btn-info',
    'type' => 'button',
    'disabled' => 'disabled',
    'title' => get_string('extend_selected_help', 'topomojo'),
]);
echo html_writer::end_div();


$attemptids = array_filter(array_map(function ($u) {
    return $u->attemptid ?? null;
}, $pageusers));
$attemptswithq = [];
if ($attemptids) {
    [$insql, $params] = $DB->get_in_or_equal($attemptids, SQL_PARAMS_NAMED);
    $records = $DB->get_records_select(
        'topomojo_attempts',
        "id $insql AND questionusageid IS NOT NULL AND questionusageid <> 0",
        $params,
        '',
        'id'
    );
    $attemptswithq = array_flip(array_keys($records));
}

foreach ($pageusers as $u) {
    $roletext = isset($userroles[$u->userid]) ? s($userroles[$u->userid]) : '─';

    $hasquestions = !empty($u->attemptid) && isset($attemptswithq[$u->attemptid]);
    $state = $manrepo->format_user_state($u, $hasquestions);

    $statushtml = $state['tooltip_html'] !== null
        ? $state['tooltip_html']
        : s($state['status_label']);

    $table->add_user_row([
        html_writer::empty_tag('input', ['type' => 'checkbox', 'class' => 'user-checkbox', 'value' => $u->userid]),
        s($u->firstname . ' ' . $u->lastname),
        $roletext,
        $statushtml,
        s($state['gamespace_text']),
        s($state['scheduled_text']),
        s($state['end_time_text']),
        $state['action_html'],
    ], ['data-userid' => $u->userid, 'data-status' => $state['status_class']]);
}
$table->finish_output();

// Show all, or back to one page at a time, as the course participants page does.
if ($perpage === TABLE_SHOW_ALL_PAGE_SIZE && count($tableusers) > $defaultperpage) {
    $perpagelink = [$defaultperpage, get_string('showperpage', '', $defaultperpage)];
} else if ($perpage < count($tableusers)) {
    $perpagelink = [TABLE_SHOW_ALL_PAGE_SIZE, get_string('showall', '', count($tableusers))];
}
if (!empty($perpagelink)) {
    $perpageurl = new moodle_url('/mod/topomojo/manage.php', ['perpage' => $perpagelink[0]] + $baseparams);
    echo html_writer::div(html_writer::link($perpageurl, $perpagelink[1]), 'mb-3');
}

// Hidden forms for modals.
echo html_writer::start_tag('form', ['id' => 'deploy-form', 'method' => 'post', 'action' => new moodle_url('/mod/topomojo/manage_action.php'), 'style' => 'display:none;']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'action', 'value' => 'deploy_selected']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'id', 'value' => $cmid]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'userids', 'id' => 'deploy-userids']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'batchsize', 'id' => 'deploy-batchsize']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
echo html_writer::end_tag('form');

echo html_writer::start_tag('form', ['id' => 'schedule-form', 'method' => 'post', 'action' => new moodle_url('/mod/topomojo/manage_action.php'), 'style' => 'display:none;']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'action', 'value' => 'schedule_selected']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'id', 'value' => $cmid]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'userids', 'id' => 'schedule-userids']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'batchsize', 'id' => 'schedule-batchsize']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'scheduledfor', 'id' => 'schedule-timestamp']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'scheduledforlocal', 'id' => 'schedule-datetime']);
echo html_writer::end_tag('form');

echo html_writer::start_tag('form', ['id' => 'extend-form', 'method' => 'post', 'action' => new moodle_url('/mod/topomojo/manage_action.php'), 'style' => 'display:none;']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'action', 'value' => 'extend_selected']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'id', 'value' => $cmid]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'userids', 'id' => 'extend-userids']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'extendinterval', 'id' => 'extend-interval']);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
echo html_writer::end_tag('form');

// Modal content templates.
echo html_writer::start_div('', ['id' => 'deploy-modal-content', 'style' => 'display:none;']);
echo html_writer::tag('p', get_string('deploy_confirm_message', 'topomojo'));
echo html_writer::tag('label', get_string('bulkdeploy_batchsize', 'topomojo') . ':', ['for' => 'deploy-batchsize-input', 'class' => 'd-block mb-2']);
echo html_writer::empty_tag('input', [
    'type' => 'number',
    'id' => 'deploy-batchsize-input',
    'value' => $maxbatchsize,
    'min' => 1,
    'max' => $maxbatchsize,
    'class' => 'form-control',
    'style' => 'width: 80px;',
    'required' => 'required',
]);
echo html_writer::tag('small', get_string('bulkdeploy_batchsize_desc', 'topomojo', $maxbatchsize), ['class' => 'form-text text-muted']);
echo html_writer::end_div();

echo html_writer::start_div('', ['id' => 'schedule-modal-content', 'style' => 'display:none;']);
echo html_writer::tag('label', get_string('scheduledfor', 'topomojo') . ':', ['for' => 'scheduledfor-input', 'class' => 'd-block mb-2']);
$defaultschedule = (new DateTimeImmutable('@' . (time() + HOURSECS)))
    ->setTimezone(core_date::get_user_timezone_object())
    ->format('Y-m-d\TH:i');
echo html_writer::empty_tag('input', [
    'type' => 'datetime-local',
    'id' => 'scheduledfor-input',
    'value' => $defaultschedule,
    'class' => 'form-control',
    'style' => 'width: 220px;',
    'required' => 'required',
]);
echo html_writer::tag('small', '', [
    'class' => 'form-text text-muted mb-3',
    'id' => 'timezone-display',
    'data-moodle-timezone' => core_date::get_user_timezone(),
]);
echo html_writer::tag('label', get_string('bulkdeploy_batchsize', 'topomojo') . ':', ['for' => 'schedule-batchsize-input', 'class' => 'd-block mb-2']);
echo html_writer::empty_tag('input', [
    'type' => 'number',
    'id' => 'schedule-batchsize-input',
    'value' => $maxbatchsize,
    'min' => 1,
    'max' => $maxbatchsize,
    'class' => 'form-control',
    'style' => 'width: 80px;',
    'required' => 'required',
]);
echo html_writer::tag('small', get_string('bulkdeploy_batchsize_desc', 'topomojo', $maxbatchsize), ['class' => 'form-text text-muted']);
echo html_writer::end_div();

echo html_writer::start_div('', ['id' => 'extend-modal-content', 'style' => 'display:none;']);
echo html_writer::tag('p', get_string('extend_confirm_message', 'topomojo'));
echo html_writer::tag('label', get_string('extendinterval', 'topomojo') . ':', ['for' => 'extend-interval-input', 'class' => 'd-block mb-2']);
echo html_writer::empty_tag('input', [
    'type' => 'number',
    'id' => 'extend-interval-input',
    'value' => (int) $topomojo->extendinterval,
    'min' => 1,
    'max' => topomojo_get_max_extend_interval(),
    'class' => 'form-control',
    'style' => 'width: 100px;',
    'required' => 'required',
]);
echo html_writer::tag('small', get_string('extendintervalmax', 'topomojo', topomojo_get_max_extend_interval()), ['class' => 'form-text text-muted']);
echo html_writer::end_div();

echo html_writer::end_div();
echo $OUTPUT->footer();
