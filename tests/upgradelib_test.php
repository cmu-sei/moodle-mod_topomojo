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

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/topomojo/db/upgradelib.php');

/**
 * Unit tests for the upgrade helpers in db/upgradelib.php.
 *
 * @package    mod_topomojo
 * @copyright  2026 Carnegie Mellon University
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversFunction('mod_topomojo_split_maxattempts_setting')]
final class upgradelib_test extends \advanced_testcase {
    /**
     * The old maxattempts value becomes both the tries cap and the lab attempts default.
     *
     * @param string|null $maxattempts The stored maxattempts value, or null if it was never saved.
     * @param string|null $maxtries A maxtries value already saved, or null.
     * @param string|null $defaultattempts A defaultattempts value already saved, or null.
     * @param string|false $expectedmaxtries
     * @param string|false $expecteddefaultattempts
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('split_maxattempts_provider')]
    public function test_split_maxattempts_setting(
        ?string $maxattempts,
        ?string $maxtries,
        ?string $defaultattempts,
        string|false $expectedmaxtries,
        string|false $expecteddefaultattempts
    ): void {
        $this->resetAfterTest();
        $stored = ['maxattempts' => $maxattempts, 'maxtries' => $maxtries, 'defaultattempts' => $defaultattempts];
        foreach ($stored as $name => $value) {
            if ($value === null) {
                unset_config($name, 'topomojo');
            } else {
                set_config($name, $value, 'topomojo');
            }
        }

        mod_topomojo_split_maxattempts_setting();

        $this->assertFalse(get_config('topomojo', 'maxattempts'));
        $this->assertSame($expectedmaxtries, get_config('topomojo', 'maxtries'));
        $this->assertSame($expecteddefaultattempts, get_config('topomojo', 'defaultattempts'));
    }

    /**
     * Data provider for test_split_maxattempts_setting.
     *
     * @return array
     */
    public static function split_maxattempts_provider(): array {
        return [
            'value carried to both settings' => ['10', null, null, '10', '10'],
            'zero is a value, not a missing setting' => ['0', null, null, '0', '0'],
            'nothing stored, nothing written' => [null, null, null, false, false],
            'saved maxtries is kept' => ['10', '4', null, '4', '10'],
            'saved defaultattempts is kept' => ['10', null, '0', '10', '0'],
            'old key removed when both are saved' => ['10', '4', '2', '4', '2'],
        ];
    }
}
