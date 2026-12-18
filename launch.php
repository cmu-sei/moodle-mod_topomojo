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

/*
TopoMojo Plugin for Moodle

Copyright 2024 Carnegie Mellon University.

NO WARRANTY. THIS CARNEGIE MELLON UNIVERSITY AND SOFTWARE ENGINEERING INSTITUTE MATERIAL IS FURNISHED ON AN "AS-IS"
BASIS.  CARNEGIE MELLON UNIVERSITY MAKES NO WARRANTIES OF ANY KIND, EITHER EXPRESSED OR IMPLIED, AS TO ANY MATTER
INCLUDING, BUT NOT LIMITED TO,  WARRANTY OF FITNESS FOR PURPOSE OR MERCHANTABILITY, EXCLUSIVITY, OR RESULTS OBTAINED
FROM USE OF THE MATERIAL.  CARNEGIE MELLON UNIVERSITY DOES NOT MAKE ANY WARRANTY OF ANY KIND WITH RESPECT TO FREEDOM
FROM PATENT, TRADEMARK, OR COPYRIGHT INFRINGEMENT. Licensed under a GNU GENERAL PUBLIC LICENSE - Version 3, 29 June
2007-style license, please see license.txt or contact permission@sei.cmu.edu for full  terms.

[DISTRIBUTION STATEMENT A] This material has been approved for public release and unlimited distribution.
Please see Copyright notice for non-US Government use and distribution.

This Software includes and/or makes use of Third-Party Software each subject to its own license.

DM24-1175
*/

/**
 * Sends a student to their lab's TopoMojo launch page with a fresh one-time ticket.
 *
 * A launch URL stored at registration carries a ticket that TopoMojo forgets 180 seconds later, so the
 * link page points here instead and the ticket is minted when the student clicks.
 *
 * @package    mod_topomojo
 * @copyright  2026 Carnegie Mellon University
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once("$CFG->dirroot/mod/topomojo/locallib.php");
require_once($CFG->libdir . '/filelib.php');

require_login();
require_sesskey();

$id = required_param('id', PARAM_ALPHANUMEXT);
// Without the sesskey, so the URL Moodle records for this page is not a working launch link.
$PAGE->set_url('/mod/topomojo/launch.php', ['id' => $id]);

$cm = topomojo_require_console_ticket_access($id);
if (!$cm) {
    throw new moodle_exception('ticketnoattempt', 'topomojo');
}

$ticket = get_ticket(setup(), $id, \mod_topomojo\local\player_identity::subject_id($USER));
if (!$ticket) {
    throw new moodle_exception('launchnoticket', 'topomojo', new moodle_url('/mod/topomojo/view.php', ['id' => $cm->id]));
}

redirect(build_topomojo_launchpoint_url(get_topomojo_gamespace_launchpoint_url($id), $ticket, $id));
