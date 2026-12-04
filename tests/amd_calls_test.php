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

/**
 * Unit tests for the AMD calls made from the PHP pages.
 *
 * @package    mod_topomojo
 * @copyright  2026 Carnegie Mellon University
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_topomojo;

defined('MOODLE_INTERNAL') || die();

/**
 * Unit tests for the AMD calls made from the PHP pages.
 *
 * @package    mod_topomojo
 * @category   test
 * @copyright  2026 Carnegie Mellon University
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class amd_calls_test extends \basic_testcase {
    /**
     * Collect every literal js_call_amd('module', 'function') call in the plugin's PHP files.
     *
     * @return array [file . ': ' . module . '::' . function => [module, function]]
     */
    public static function amd_calls_provider(): array {
        $root = dirname(__DIR__);
        $calls = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            $relative = substr($file->getPathname(), strlen($root) + 1);
            if ($file->getExtension() !== 'php' || preg_match('#^(tests|vendor|node_modules|\.git)/#', $relative)) {
                continue;
            }
            $source = file_get_contents($file->getPathname());
            preg_match_all("/js_call_amd\(\s*['\"]([^'\"]+)['\"]\s*,\s*['\"]([^'\"]+)['\"]/", $source, $matches, PREG_SET_ORDER);
            foreach ($matches as $match) {
                $calls[$relative . ': ' . $match[1] . '::' . $match[2]] = [$match[1], $match[2]];
            }
        }
        return $calls;
    }

    /**
     * Moodle turns js_call_amd into amd.<function>(...), which throws when the module does not
     * return that function and stops the other modules queued on the page. core/tooltip returns
     * a constructor with no init, so calling its init broke every running lab page.
     *
     * @param string $module The AMD module name, such as mod_topomojo/clock.
     * @param string $function The function js_call_amd calls on it.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('amd_calls_provider')]
    public function test_called_function_exists_in_module(string $module, string $function): void {
        global $CFG;

        [$component, $name] = explode('/', $module, 2);
        if ($component === 'mod_topomojo') {
            $path = dirname(__DIR__) . "/amd/src/{$name}.js";
        } else if ($component === 'core') {
            $path = "{$CFG->dirroot}/lib/amd/src/{$name}.js";
        } else {
            $directory = \core_component::get_component_directory($component);
            $path = "{$directory}/amd/src/{$name}.js";
        }
        if (!is_readable($path)) {
            if ($component === 'mod_topomojo') {
                $this->fail("{$module} has no source file at {$path}.");
            }
            $this->markTestSkipped("No source file for {$module}.");
        }
        $source = file_get_contents($path);
        $this->assertMatchesRegularExpression(
            '/\b' . preg_quote($function, '/') . '\b\s*[:(]|export\s+(const|function)\s+' . preg_quote($function, '/') . '\b/',
            $source,
            "{$module} does not provide {$function}, so js_call_amd would throw in the browser."
        );
    }
}
