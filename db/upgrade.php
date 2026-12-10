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
BASIS. CARNEGIE MELLON UNIVERSITY MAKES NO WARRANTIES OF ANY KIND, EITHER EXPRESSED OR IMPLIED, AS TO ANY MATTER
INCLUDING, BUT NOT LIMITED TO, WARRANTY OF FITNESS FOR PURPOSE OR MERCHANTABILITY, EXCLUSIVITY, OR RESULTS OBTAINED FROM
USE OF THE MATERIAL. CARNEGIE MELLON UNIVERSITY DOES NOT MAKE ANY WARRANTY OF ANY KIND WITH RESPECT TO FREEDOM FROM
PATENT, TRADEMARK, OR COPYRIGHT INFRINGEMENT. Licensed under a GNU GENERAL PUBLIC LICENSE - Version 3, 29 June
2007-style license, please see license.txt or contact permission@sei.cmu.edu for full terms.

[DISTRIBUTION STATEMENT A] This material has been approved for public release and unlimited distribution.
Please see Copyright notice for non-US Government use and distribution.

This Software includes and/or makes use of Third-Party Software each subject to its own license.

DM24-1175
*/

defined('MOODLE_INTERNAL') || die;

/**
 * topomojo module upgrade code
 *
 * This file keeps track of upgrades to
 * the resource module
 *
 * Sometimes, changes between versions involve
 * alterations to database structures and other
 * major things that may break installations.
 *
 * The upgrade function in this file will attempt
 * to perform all the necessary actions to upgrade
 * your older installation to the current version.
 *
 * If there's something it cannot do itself, it
 * will tell you what you need to do.
 *
 * The commands in here will all be database-neutral,
 * using the methods of database_manager class
 *
 * Please do not forget to use upgrade_set_timeout()
 * before any action that may take longer time to finish.
 *
 * @package    mod_topomojo
 * @copyright  2024 Carnegie Mellon University
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
function xmldb_topomojo_upgrade($oldversion) {
    global $CFG, $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2022070602) {
        // Rename field eventtemplateid on table topomojo to gamespaceid.
        $table = new xmldb_table('topomojo');
        $field = new xmldb_field('eventtemplateid', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null, 'intro');

        // Launch rename field gamespaceid.
        $dbman->rename_field($table, $field, 'gamespaceid');

        // TopoMojo savepoint reached.
        upgrade_mod_savepoint(true, 2022070602, 'topomojo');
    }

    if ($oldversion < 2022070603) {
        // Rename field gamespaceid on table topomojo to workspaceid.
        $table = new xmldb_table('topomojo');
        $field = new xmldb_field('gamespaceid', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null, 'intro');

        // Launch rename field workspaceid.
        $dbman->rename_field($table, $field, 'workspaceid');

        // TopoMojo savepoint reached.
        upgrade_mod_savepoint(true, 2022070603, 'topomojo');
    }

    if ($oldversion < 2022070700) {
        // Rename field scenarioid on table topomojo_attempts to workspaceid.
        $table = new xmldb_table('topomojo_attempts');
        $field = new xmldb_field('scenarioid', XMLDB_TYPE_TEXT, null, null, null, null, null, 'intro');

        // Launch rename field workspaceid.
        $dbman->rename_field($table, $field, 'workspaceid');

        // TopoMojo savepoint reached.
        upgrade_mod_savepoint(true, 2022070700, 'topomojo');
    }

    if ($oldversion < 2022070701) {
        // Define field launchpointurl to be added to topomojo_attempts.
        $table = new xmldb_table('topomojo_attempts');
        $field = new xmldb_field('launchpointurl', XMLDB_TYPE_TEXT, '255', null, null, null, null, null);

        // Conditionally launch add field launchpointurl.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // TopoMojo savepoint reached.
        upgrade_mod_savepoint(true, 2022070701, 'topomojo');
    }

    if ($oldversion < 2022070702) {
        // Define field duration to be added to topomojo.
        $table = new xmldb_table('topomojo');
        $field = new xmldb_field('duration', XMLDB_TYPE_INTEGER, '10', null, null, null, null, null);

        // Conditionally launch add field duration.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // TopoMojo savepoint reached.
        upgrade_mod_savepoint(true, 2022070702, 'topomojo');
    }

    if ($oldversion < 2022071401) {
        // Define field reviewattempt to be added to topomojo.
        $table = new xmldb_table('topomojo');
        $field = new xmldb_field('reviewattempt', XMLDB_TYPE_INTEGER, '6', null, XMLDB_NOTNULL, null, '0', 'timemodified');

        // Conditionally launch add field reviewattempt.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Define field reviewcorrectness to be added to topomojo.
        $table = new xmldb_table('topomojo');
        $field = new xmldb_field('reviewcorrectness', XMLDB_TYPE_INTEGER, '6', null, XMLDB_NOTNULL, null, '0', 'reviewattempt');

        // Conditionally launch add field reviewcorrectness.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Define field reviewmarks to be added to topomojo.
        $table = new xmldb_table('topomojo');
        $field = new xmldb_field('reviewmarks', XMLDB_TYPE_INTEGER, '6', null, XMLDB_NOTNULL, null, '0', 'reviewcorrectness');

        // Conditionally launch add field reviewmarks.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Define field reviewspecificfeedback to be added to topomojo.
        $table = new xmldb_table('topomojo');
        $field = new xmldb_field('reviewspecificfeedback', XMLDB_TYPE_INTEGER, '6', null, XMLDB_NOTNULL, null, '0', 'reviewmarks');

        // Conditionally launch add field reviewspecificfeedback.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Define field reviewgeneralfeedback to be added to topomojo.
        $table = new xmldb_table('topomojo');
        $field = new xmldb_field(
            'reviewgeneralfeedback',
            XMLDB_TYPE_INTEGER,
            '6',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'reviewspecificfeedback'
        );

        // Conditionally launch add field reviewgeneralfeedback.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Define field reviewrightanswer to be added to topomojo.
        $table = new xmldb_table('topomojo');
        $field = new xmldb_field(
            'reviewrightanswer',
            XMLDB_TYPE_INTEGER,
            '6',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'reviewgeneralfeedback'
        );

        // Conditionally launch add field reviewrightanswer.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Define field reviewoverallfeedback to be added to topomojo.
        $table = new xmldb_table('topomojo');
        $field = new xmldb_field(
            'reviewoverallfeedback',
            XMLDB_TYPE_INTEGER,
            '6',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'reviewrightanswer'
        );

        // Conditionally launch add field reviewoverallfeedback.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Define field reviewmanualcomment to be added to topomojo.
        $table = new xmldb_table('topomojo');
        $field = new xmldb_field(
            'reviewmanualcomment',
            XMLDB_TYPE_INTEGER,
            '6',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'reviewoverallfeedback'
        );

        // Conditionally launch add field reviewmanualcomment.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Define field preferredbehaviour to be added to topomojo.
        $table = new xmldb_table('topomojo');
        $field = new xmldb_field('preferredbehaviour', XMLDB_TYPE_CHAR, '32', null, XMLDB_NOTNULL, null, null, 'shuffleanswers');

        // Conditionally launch add field preferredbehaviour.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // TopoMojo savepoint reached.
        upgrade_mod_savepoint(true, 2022071401, 'topomojo');
    }

    if ($oldversion < 2022071403) {
        // Rename field vmapp on table topomojo to embed.
        $table = new xmldb_table('topomojo');
        $field = new xmldb_field('vmapp', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '1', 'workspaceid');

        // Launch rename field vmapp.
        $dbman->rename_field($table, $field, 'embed');

        // TopoMojo savepoint reached.
        upgrade_mod_savepoint(true, 2022071403, 'topomojo');
    }

    if ($oldversion < 2022071805) {
        // Define field layout to be added to topomojo_attempts.
        $table = new xmldb_table('topomojo_attempts');
        $field = new xmldb_field('layout', XMLDB_TYPE_TEXT, '255', null, null, null, null, 'launchpointurl');

        // Conditionally launch add field layout.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // TopoMojo savepoint reached.
        upgrade_mod_savepoint(true, 2022071805, 'topomojo');
    }

    if ($oldversion < 2022071901) {
        // Define table topomojo_tasks to be dropped.
        $table = new xmldb_table('topomojo_tasks');

        // Conditionally launch drop table for topomojo_tasks.
        if ($dbman->table_exists($table)) {
            $dbman->drop_table($table);
        }
        // Define table topomojo_tasks_results to be dropped.
        $table = new xmldb_table('topomojo_tasks_results');

        // Conditionally launch drop table for topomojo_tasks_results.
        if ($dbman->table_exists($table)) {
            $dbman->drop_table($table);
        }

        // Rename field quesntionusageid on table topomojo_attempts to questionusageid.
        $table = new xmldb_table('topomojo_attempts');
        $field = new xmldb_field('quesntionusageid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'layout');

        // Launch rename field uniqueid.
        $dbman->rename_field($table, $field, 'questionusageid');

        // Define field sumgrades to be dropped from topomojo.
        $table = new xmldb_table('topomojo');
        $field = new xmldb_field('sumgrades');

        // Conditionally launch drop field sumgrades.
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }

        // Rename field layout on table topomojo to questionorder.
        $table = new xmldb_table('topomojo');
        $field = new xmldb_field('layout', XMLDB_TYPE_TEXT, '255', null, null, null, null, 'reviewmanualcomment');

        // Launch rename field layout.
        $dbman->rename_field($table, $field, 'questionorder');
        // TopoMojo savepoint reached.
        upgrade_mod_savepoint(true, 2022071901, 'topomojo');
    }

    if ($oldversion < 2022072000) {
        // Define table topomojo_questions to be created.
        $table = new xmldb_table('topomojo_questions');

        // Adding fields to table topomojo_questions.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('topomojoid', XMLDB_TYPE_INTEGER, '11', null, XMLDB_NOTNULL, null, null);
        $table->add_field('questionid', XMLDB_TYPE_INTEGER, '11', null, XMLDB_NOTNULL, null, null);
        $table->add_field('points', XMLDB_TYPE_NUMBER, '12, 7', null, XMLDB_NOTNULL, null, '0');

        // Adding keys to table topomojo_questions.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('topomojoid', XMLDB_KEY_FOREIGN, ['id'], 'quiz', ['id']);
        $table->add_key('questionid', XMLDB_KEY_FOREIGN, ['questionid'], 'question', ['id']);

        // Conditionally launch create table for topomojo_questions.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // TopoMojo savepoint reached.
        upgrade_mod_savepoint(true, 2022072000, 'topomojo');
    }
    if ($oldversion < 2022072001) {
        // Define field duration to be added to topomojo.
        $table = new xmldb_table('topomojo');
        $field = new xmldb_field('duration', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'preferredbehaviour');

        // Conditionally launch add field duration.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // TopoMojo savepoint reached.
        upgrade_mod_savepoint(true, 2022072001, 'topomojo');
    }
    if ($oldversion < 2022072002) {
        // Rename field quesntionusageid on table topomojo_attempts to questionusageid.
        $table = new xmldb_table('topomojo_attempts');
        $field = new xmldb_field('quesntionusageid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'layout');

        // Launch rename field quesntionusageid.
        $dbman->rename_field($table, $field, 'questionusageid');

        // TopoMojo savepoint reached.
        upgrade_mod_savepoint(true, 2022072002, 'topomojo');
    }
    if ($oldversion < 2022072003) {
        // Define field duration to be added to topomojo_grades.
        $table = new xmldb_table('topomojo_grades');
        $field = new xmldb_field('duration', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null, 'topomojoid');

        // Conditionally launch add field duration.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // TopoMojo savepoint reached.
        upgrade_mod_savepoint(true, 2022072003, 'topomojo');
    }
    if ($oldversion < 2022072004) {
        // Define field duration to be dropped from topomojo_grades.
        $table = new xmldb_table('topomojo_grades');
        $field = new xmldb_field('duration');

        // Conditionally launch drop field duration.
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }

        // TopoMojo savepoint reached.
        upgrade_mod_savepoint(true, 2022072004, 'topomojo');
    }
    if ($oldversion < 2022072100) {
        // Define field tasks to be dropped from topomojo_attempts.
        $table = new xmldb_table('topomojo_attempts');
        $field = new xmldb_field('tasks');

        // Conditionally launch drop field tasks.
        if ($dbman->field_exists($table, $field)) {
            $dbman->drop_field($table, $field);
        }

        // Define field importchallenge to be added to topomojo.
        $table = new xmldb_table('topomojo');
        $field = new xmldb_field('importchallenge', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '0', 'duration');

        // Conditionally launch add field importchallenge.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // TopoMojo savepoint reached.
        upgrade_mod_savepoint(true, 2022072100, 'topomojo');
    }
    if ($oldversion < 2022072101) {
        // Define field variant to be added to topomojo.
        $table = new xmldb_table('topomojo');
        $field = new xmldb_field('variant', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '0', 'importchallenge');

        // Conditionally launch add field variant.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        // Define field variant to be added to topomojo_attempts.
        $table = new xmldb_table('topomojo_attempts');
        $field = new xmldb_field('variant', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '0', 'questionusageid');

        // Conditionally launch add field variant.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Define field endlab to be added to topomojo.
        $table = new xmldb_table('topomojo');
        $field = new xmldb_field('endlab', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '0', 'duration');

        // Conditionally launch add field endlab.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // TopoMojo savepoint reached.
        upgrade_mod_savepoint(true, 2022072101, 'topomojo');
    }
    if ($oldversion < 2024070304) {
        // Define field endlab to be added to topomojo.
        $table = new xmldb_table('topomojo');
        $field = new xmldb_field('endlab', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '0', 'duration');

        // Conditionally launch add field endlab.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        // TopoMojo savepoint reached.
        upgrade_mod_savepoint(true, 2024070304, 'topomojo');
    }
    if ($oldversion < 2024100304) {
        // Define table topomojo_questions to be updated.
        $table = new xmldb_table('topomojo_questions');

        // Now, add the correct foreign key for topomojoid.
        $key = new xmldb_key('topomojoid', XMLDB_KEY_FOREIGN, ['topomojoid'], 'topomojo', ['id']);
        $dbman->add_key($table, $key);

        // Define table topomojo_grades to be updated.
        $table = new xmldb_table('topomojo_grades');

        // Adding foreign key for topomojoid, referencing the topomojo table.
        $key = new xmldb_key('topomojoid_fk', XMLDB_KEY_FOREIGN, ['topomojoid'], 'topomojo', ['id']);
        $dbman->add_key($table, $key);

        // Savepoint reached.
        upgrade_mod_savepoint(true, 2024100304, 'topomojo');
    }
    if ($oldversion < 2024102301) {
        // Define field endlab to be added to topomojo.
        $table = new xmldb_table('topomojo');
        $field = new xmldb_field('attempts', XMLDB_TYPE_INTEGER, '6', null, XMLDB_NOTNULL, null, '0', 'variant');

        // Conditionally launch add field attempts.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $field = new xmldb_field('submissions', XMLDB_TYPE_INTEGER, '6', null, XMLDB_NOTNULL, null, '0', 'attempts');
        // Conditionally launch add field submissions.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Savepoint reached.
        upgrade_mod_savepoint(true, 2024102301, 'topomojo');
    }

    if ($oldversion < 2024102302) {
        // Define key questionusageid (foreign-unique) to be dropped form topomojo_attempts.
        $table = new xmldb_table('topomojo_attempts');
        $key = new xmldb_key('questionusageid', XMLDB_KEY_FOREIGN_UNIQUE, ['questionusageid'], 'question_usages', ['id']);

        // Launch drop key questionusageid.
        $dbman->drop_key($table, $key);

        // Savepoint reached.
        upgrade_mod_savepoint(true, 2024102302, 'topomojo');
    }
    if ($oldversion < 2025022402) {
        // Define field contentlicense to be added to topomojo.
        $table = new xmldb_table('topomojo');
        $field = new xmldb_field('contentlicense', XMLDB_TYPE_TEXT, 'medium', null, null, null, null, 'submissions');

        // Conditionally launch add field contentlicense.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        // Define field contentlicense to be added to topomojo.
        $table = new xmldb_table('topomojo');
        $field = new xmldb_field('showcontentlicense', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'submissions');

        // Conditionally launch add field contentlicense.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        // TopoMojo savepoint reached.
        upgrade_mod_savepoint(true, 2025022402, 'topomojo');
    }

    if ($oldversion < 2025101603) {
        $table = new xmldb_table('topomojo');
        $field = new xmldb_field('isfeatured', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'showcontentlicense');

        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_mod_savepoint(true, 2025101603, 'topomojo');
    }

    if ($oldversion < 2026020502) {
        // Define field content to be added to topomojo.
        $table = new xmldb_table('topomojo');
        $field = new xmldb_field('content', XMLDB_TYPE_TEXT, null, null, null, null, null, 'isfeatured');

        // Conditionally launch add field content.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Define field contentformat to be added to topomojo.
        $field = new xmldb_field('contentformat', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '0', 'content');

        // Conditionally launch add field contentformat.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // TopoMojo savepoint reached.
        upgrade_mod_savepoint(true, 2026020502, 'topomojo');
    }

    if ($oldversion < 2026031608) {
        // Define field preview to be added to topomojo_attempts.
        $table = new xmldb_table('topomojo_attempts');
        $field = new xmldb_field('preview', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'variant');

        // Conditionally launch add field preview.
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // TopoMojo savepoint reached.
        upgrade_mod_savepoint(true, 2026031608, 'topomojo');
    }

    if ($oldversion < 2026051500) {
        $tables = [
            'topomojo_bulkdeploy_job',
            'topomojo_bulkdeploy_user',
        ];
        foreach ($tables as $tablename) {
            $table = new xmldb_table($tablename);
            if (!$dbman->table_exists($table)) {
                // Use the install.xml definition.
                $dbman->install_one_table_from_xmldb_file(
                    $CFG->dirroot . '/mod/topomojo/db/install.xml',
                    $tablename
                );
            }
        }
        upgrade_mod_savepoint(true, 2026051500, 'topomojo');
    }

    if ($oldversion < 2026051504) {
        $table = new xmldb_table('topomojo_bulkdeploy_job');
        $field = new xmldb_field(
            'scheduledfor',
            XMLDB_TYPE_INTEGER,
            '10',
            null,
            null,
            null,
            null,
            'timecancelled'
        );

        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_mod_savepoint(true, 2026051504, 'topomojo');
    }

    if ($oldversion < 2026060200) {
        // Migrate state column from numeric values to string values to match core quiz pattern.
        // Old: 0='notstarted', 10='inprogress', 20='abandoned', 30='finished'
        // New: 'notstarted', 'inprogress', 'abandoned', 'finished'.
        $DB->execute("UPDATE {topomojo_attempts} SET state = 'notstarted' WHERE state = '0'");
        $DB->execute("UPDATE {topomojo_attempts} SET state = 'inprogress' WHERE state = '10'");
        $DB->execute("UPDATE {topomojo_attempts} SET state = 'abandoned' WHERE state = '20'");
        $DB->execute("UPDATE {topomojo_attempts} SET state = 'finished' WHERE state = '30'");

        upgrade_mod_savepoint(true, 2026060200, 'topomojo');
    }

    if ($oldversion < 2026070801) {
        $table = new xmldb_table('topomojo');
        $field = new xmldb_field('extendinterval', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '60', 'extendevent');

        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_mod_savepoint(true, 2026070801, 'topomojo');
    }

    if ($oldversion < 2026090501) {
        // Data hygiene for challenge questions and their grade residue. Steps 1, 2 and 4 remove
        // plugin-owned rows that render as a missing/blank question section or that could resurface
        // on a future attempt; step 3 pins version-less references. None of this changes a student's
        // visible gradebook grade - the gradebook-side correction (grade_grades) is intentionally
        // NOT done here, it needs a report-first review before any student grade is altered.
        // Each step logs its count via mtrace() so the upgrade log records what ran on each site.
        // All steps are idempotent and the savepoint is only reached at the end, so a mid-run
        // failure re-runs harmlessly.

        // 1. Orphan topomojo_questions links: the referenced question no longer exists. These
        // accumulate on every re-import and leave stale ids in questionorder (step 2). This
        // deletion is what creates most of the stale questionorder entries step 2 then cleans,
        // so it must run first.
        $orphanlinks = $DB->count_records_select(
            'topomojo_questions',
            "NOT EXISTS (SELECT 1 FROM {question} q WHERE q.id = {topomojo_questions}.questionid)"
        );
        $DB->execute("DELETE FROM {topomojo_questions}
                       WHERE NOT EXISTS (SELECT 1 FROM {question} q WHERE q.id = {topomojo_questions}.questionid)");
        mtrace("mod_topomojo: deleted $orphanlinks orphan topomojo_questions link(s)");

        // 2. Stale questionorder ids: entries pointing at topomojo_questions rows that no longer
        // exist (including any just deleted in step 1). refresh_questions() already prunes these
        // lazily on load; do it in bulk so activities render correctly before first view.
        // Activities left with no valid ids get questionorder = NULL, which view.php treats as
        // "no questions" (auto-import path / the new zero-question notice) - a visible state
        // change, so their ids are logged.
        $ownedbyactivity = [];
        $idrs = $DB->get_recordset('topomojo_questions', null, '', 'id, topomojoid');
        foreach ($idrs as $q) {
            $ownedbyactivity[$q->topomojoid][$q->id] = true;
        }
        $idrs->close();

        $staleremoved = 0;
        $nulledids = [];
        $rs = $DB->get_recordset_select(
            'topomojo',
            "questionorder IS NOT NULL AND questionorder <> ''",
            null,
            '',
            'id, questionorder'
        );
        foreach ($rs as $rec) {
            $owned = $ownedbyactivity[$rec->id] ?? [];
            $valid = [];
            foreach (explode(',', $rec->questionorder) as $tqid) {
                $tqid = trim($tqid);
                if ($tqid === '') {
                    continue;
                }
                if (isset($owned[$tqid])) {
                    $valid[] = $tqid;
                } else {
                    $staleremoved++;
                }
            }
            $neworder = empty($valid) ? null : implode(',', $valid);
            if ($neworder !== $rec->questionorder) {
                $DB->set_field('topomojo', 'questionorder', $neworder, ['id' => $rec->id]);
                if ($neworder === null) {
                    $nulledids[] = $rec->id;
                }
            }
        }
        $rs->close();
        mtrace("mod_topomojo: removed $staleremoved stale questionorder id(s)");
        if (!empty($nulledids)) {
            mtrace("mod_topomojo: cleared questionorder (now NULL) on " . count($nulledids)
                . " activity id(s): " . implode(', ', $nulledids));
        }

        // 3. NULL question_references.version for this plugin's slot references. NOT residue
        // removal: a NULL version means "always use the latest version", so this PINS the
        // reference to the current (latest) version, matching how the import path pins new
        // references (#60). Inert unless a new version of one of these questions is created.
        $nullversionrefs = $DB->count_records_select(
            'question_references',
            "component = ? AND questionarea = ? AND version IS NULL",
            ['mod_topomojo', 'slot']
        );
        $DB->execute("UPDATE {question_references}
                         SET version = (SELECT MAX(qv.version) FROM {question_versions} qv
                                         WHERE qv.questionbankentryid = {question_references}.questionbankentryid)
                       WHERE component = 'mod_topomojo' AND questionarea = 'slot' AND version IS NULL");
        mtrace("mod_topomojo: pinned $nullversionrefs NULL-version slot reference(s) to latest");

        // 4. Orphan topomojo_grades: a grade row with no surviving attempt for that (activity, user).
        // topomojo_get_user_grades INNER JOINs grades to attempts, so today the join hides these -
        // but a new attempt would rejoin the stale row and grade the student on a deleted score.
        // This is plugin-owned data; deleting it changes no gradebook grade.
        $orphangrades = $DB->count_records_select(
            'topomojo_grades',
            "NOT EXISTS (SELECT 1 FROM {topomojo_attempts} ta
                          WHERE ta.topomojoid = {topomojo_grades}.topomojoid
                            AND ta.userid = {topomojo_grades}.userid)"
        );
        $DB->execute("DELETE FROM {topomojo_grades}
                       WHERE NOT EXISTS (SELECT 1 FROM {topomojo_attempts} ta
                                          WHERE ta.topomojoid = {topomojo_grades}.topomojoid
                                            AND ta.userid = {topomojo_grades}.userid)");
        mtrace("mod_topomojo: deleted $orphangrades orphan topomojo_grades row(s)");

        upgrade_mod_savepoint(true, 2026090501, 'topomojo');
    }

    if ($oldversion < 2026121000) {
        // The cap on Tries per question was stored as maxattempts, a name that read as the
        // lab attempt limit. Carry the site's value over to maxtries.
        $maxattempts = get_config('topomojo', 'maxattempts');
        if ($maxattempts !== false) {
            set_config('maxtries', $maxattempts, 'topomojo');
            unset_config('maxattempts', 'topomojo');
        }

        upgrade_mod_savepoint(true, 2026121000, 'topomojo');
    }

    return true;
}
