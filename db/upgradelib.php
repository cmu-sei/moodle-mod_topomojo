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
 * Helpers for the upgrade steps in db/upgrade.php.
 *
 * @package    mod_topomojo
 * @copyright  2026 Carnegie Mellon University
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Splits the old maxattempts site setting into the two settings that replace it.
 *
 * maxattempts capped Tries per question and was also the default for Lab attempts allowed. Its value
 * is carried to maxtries and to defaultattempts, so that an upgraded site offers the same choices and
 * the same default as before. A value an administrator has already saved under a new name is kept.
 *
 * @return void
 */
function mod_topomojo_split_maxattempts_setting(): void {
    $maxattempts = get_config('topomojo', 'maxattempts');
    if ($maxattempts === false) {
        return;
    }

    foreach (['maxtries', 'defaultattempts'] as $name) {
        if (get_config('topomojo', $name) === false) {
            set_config($name, $maxattempts, 'topomojo');
        }
    }
    unset_config('maxattempts', 'topomojo');
}
