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
 * topomojo module main user interface
 *
 * @package    mod_topomojo
 * @copyright  2024 Carnegie Mellon University
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('AJAX_SCRIPT', true);

require_once(__DIR__ . '/../../config.php');
require_once("$CFG->dirroot/mod/topomojo/locallib.php");
require_once($CFG->libdir . '/filelib.php');

require_login();
require_sesskey();

$id = required_param('id', PARAM_ALPHANUMEXT);

// The ticket signs the browser in to TopoMojo, so only the user whose lab this is gets one.
$attempt = topomojo_get_open_attempt_for_gamespace($USER->id, $id);
if (!$attempt) {
    http_response_code(403);
    echo json_encode([
        'message' => get_string('ticketnoattempt', 'topomojo'),
        'gamespace' => $id,
    ]);
    die;
}

$cm = get_coursemodule_from_instance('topomojo', $attempt->topomojoid, 0, false, MUST_EXIST);
require_login($cm->course, false, $cm);
require_capability('mod/topomojo:view', context_module::instance($cm->id));

$response = [];

$auth = setup();
$result = get_ticket($auth);

if (!$result) {
    header('HTTP/1.1 500 Error');
    $response['message'] = "error with get_ticket";
    $response['gamespace'] = $id;
} else {
    header('HTTP/1.1 200 OK');
    $response['ticket'] = $result;
}

echo json_encode($response);
