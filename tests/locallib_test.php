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
 * Unit tests for locallib.php functions.
 *
 * @package    mod_topomojo
 * @copyright  2024 Carnegie Mellon University
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_topomojo;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/topomojo/locallib.php');
require_once($CFG->libdir . '/adminlib.php');

/**
 * Unit tests for topomojo locallib functions.
 *
 * @package    mod_topomojo
 * @copyright  2024 Carnegie Mellon University
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversFunction('setup')]
#[\PHPUnit\Framework\Attributes\CoversFunction('topomojo_configure_api_client')]
#[\PHPUnit\Framework\Attributes\CoversFunction('topomojo_get_attempt_by_gamespace')]
#[\PHPUnit\Framework\Attributes\CoversFunction('topomojo_user_has_gamespace_attempt')]
#[\PHPUnit\Framework\Attributes\CoversFunction('topomojo_get_live_attempt_for_gamespace')]
#[\PHPUnit\Framework\Attributes\CoversFunction('topomojo_require_console_ticket_access')]
#[\PHPUnit\Framework\Attributes\CoversFunction('get_ticket')]
#[\PHPUnit\Framework\Attributes\CoversFunction('get_legacy_ticket')]
#[\PHPUnit\Framework\Attributes\CoversFunction('build_topomojo_launchpoint_url')]
#[\PHPUnit\Framework\Attributes\CoversFunction('topomojo_get_console_ticket')]
#[\PHPUnit\Framework\Attributes\CoversFunction('topomojo_active_lab_limit_reached')]
final class locallib_test extends \advanced_testcase {
    /**
     * Test the API-key and external-manager configuration matrix.
     *
     * @param bool $enableapikey
     * @param bool $enablemanagername
     * @param string $managername
     * @param true|string $expected
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('auth_configuration_provider')]
    public function test_validate_auth_configuration(
        bool $enableapikey,
        bool $enablemanagername,
        string $managername,
        $expected
    ): void {
        $result = topomojo_validate_auth_configuration(
            $enableapikey,
            $enablemanagername,
            $managername
        );

        $this->assertSame($expected, $result);
    }

    /**
     * Provides authentication configuration combinations.
     *
     * @return array
     */
    public static function auth_configuration_provider(): array {
        return [
            'API key off, manager off' => [false, false, '', true],
            'API key off, manager on' => [false, true, '', true],
            'API key on, manager configured' => [true, true, 'topomojo-manager', true],
            'API key on, manager off' => [
                true,
                false,
                'topomojo-manager',
                get_string('configapikeymanagerrequired', 'topomojo'),
            ],
            'API key on, manager name empty' => [
                true,
                true,
                '',
                get_string('configapikeymanagernamerequired', 'topomojo'),
            ],
        ];
    }

    /**
     * Test that an invalid legacy configuration has a clear runtime error.
     */
    public function test_invalid_auth_configuration_has_clear_runtime_error(): void {
        $this->resetAfterTest();
        set_config('enableapikey', 1, 'topomojo');
        set_config('enablemanagername', 0, 'topomojo');

        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('configapikeymanagerrequired', 'topomojo'));

        topomojo_require_valid_auth_configuration();
    }

    /**
     * Test that API-key authentication requires a manager name at runtime.
     */
    public function test_empty_manager_name_has_clear_runtime_error(): void {
        $this->resetAfterTest();
        set_config('enableapikey', 1, 'topomojo');
        set_config('enablemanagername', 1, 'topomojo');
        set_config('managername', ' ', 'topomojo');

        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('configapikeymanagernamerequired', 'topomojo'));

        topomojo_require_valid_auth_configuration();
    }

    /**
     * Test that the settings checkbox rejects enabling the API key without a manager user.
     */
    public function test_setting_rejects_apikey_without_manager(): void {
        $this->resetAfterTest();
        set_config('enableapikey', 0, 'topomojo');
        set_config('enablemanagername', 0, 'topomojo');

        $setting = new \mod_topomojo_auth_checkbox_setting(
            'topomojo/enableapikey',
            'API key',
            '',
            0
        );

        $result = $setting->write_setting(1);

        $this->assertSame(get_string('configapikeymanagerrequired', 'topomojo'), $result);
        $this->assertEmpty(get_config('topomojo', 'enableapikey'));
    }

    /**
     * Test that the settings checkbox accepts the API key when the manager user is enabled.
     */
    public function test_setting_accepts_apikey_with_manager(): void {
        $this->resetAfterTest();
        set_config('enableapikey', 0, 'topomojo');
        set_config('enablemanagername', 1, 'topomojo');
        set_config('managername', 'topomojo-manager', 'topomojo');

        $setting = new \mod_topomojo_auth_checkbox_setting(
            'topomojo/enableapikey',
            'API key',
            '',
            0
        );

        $this->assertSame('', $setting->write_setting(1));
        $this->assertEquals(1, get_config('topomojo', 'enableapikey'));
    }

    /**
     * Test that the settings checkbox rejects an API key with no manager name.
     */
    public function test_setting_rejects_apikey_without_manager_name(): void {
        $this->resetAfterTest();
        set_config('enableapikey', 0, 'topomojo');
        set_config('enablemanagername', 1, 'topomojo');
        set_config('managername', '', 'topomojo');

        $setting = new \mod_topomojo_auth_checkbox_setting(
            'topomojo/enableapikey',
            'API key',
            '',
            0
        );

        $result = $setting->write_setting(1);

        $this->assertSame(get_string('configapikeymanagernamerequired', 'topomojo'), $result);
        $this->assertEmpty(get_config('topomojo', 'enableapikey'));
    }

    /**
     * Test that disabling the manager user is rejected while the API key is enabled.
     */
    public function test_setting_rejects_disabling_manager_with_apikey(): void {
        $this->resetAfterTest();
        set_config('enableapikey', 1, 'topomojo');
        set_config('enablemanagername', 1, 'topomojo');

        $setting = new \mod_topomojo_auth_checkbox_setting(
            'topomojo/enablemanagername',
            'Manager user',
            '',
            0
        );

        $result = $setting->write_setting(0);

        $this->assertSame(get_string('configapikeymanagerrequired', 'topomojo'), $result);
        $this->assertEquals(1, get_config('topomojo', 'enablemanagername'));
    }

    /**
     * Test that the manager user can be disabled when the API key is disabled.
     */
    public function test_setting_allows_disabling_manager_without_apikey(): void {
        $this->resetAfterTest();
        set_config('enableapikey', 0, 'topomojo');
        set_config('enablemanagername', 1, 'topomojo');

        $setting = new \mod_topomojo_auth_checkbox_setting(
            'topomojo/enablemanagername',
            'Manager user',
            '',
            0
        );

        $this->assertSame('', $setting->write_setting(0));
        $this->assertEmpty(get_config('topomojo', 'enablemanagername'));
    }

    /**
     * Test that the manager-name setting rejects clearing the value while API-key authentication is enabled.
     */
    public function test_manager_name_setting_rejects_empty_value_with_apikey(): void {
        $this->resetAfterTest();
        set_config('enableapikey', 1, 'topomojo');
        set_config('enablemanagername', 1, 'topomojo');
        set_config('managername', 'topomojo-manager', 'topomojo');

        $setting = new \mod_topomojo_managername_setting(
            'topomojo/managername',
            'Manager Name',
            '',
            '',
            PARAM_TEXT,
            60
        );

        $result = $setting->write_setting(' ');

        $this->assertSame(get_string('configapikeymanagernamerequired', 'topomojo'), $result);
        $this->assertSame('topomojo-manager', get_config('topomojo', 'managername'));
    }

    /**
     * Test that a submitted API-key configuration requires a manager name.
     */
    public function test_manager_name_setting_rejects_empty_submitted_value_with_apikey(): void {
        $this->resetAfterTest();
        set_config('enableapikey', 0, 'topomojo');
        set_config('enablemanagername', 0, 'topomojo');

        $setting = new \mod_topomojo_managername_setting(
            'topomojo/managername',
            'Manager Name',
            '',
            '',
            PARAM_TEXT,
            60
        );
        $post = $_POST;

        try {
            $_POST['s_topomojo_enableapikey'] = 1;
            $_POST['s_topomojo_enablemanagername'] = 1;

            $result = $setting->write_setting('');
        } finally {
            $_POST = $post;
        }

        $this->assertSame(get_string('configapikeymanagernamerequired', 'topomojo'), $result);
        $this->assertEmpty(get_config('topomojo', 'managername'));
    }

    /**
     * Test that gamespace-limit lookup rejects an invalid legacy configuration clearly.
     */
    public function test_get_gamespace_limit_rejects_invalid_auth_configuration(): void {
        $this->resetAfterTest();
        set_config('enableapikey', 1, 'topomojo');
        set_config('enablemanagername', 0, 'topomojo');

        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('configapikeymanagerrequired', 'topomojo'));

        get_gamespace_limit(new \curl());
    }

    /**
     * Test that gamespace-limit lookup reads the limit from each TopoMojo user endpoint.
     *
     * @param bool $apikey Whether the API key and manager name path is configured.
     * @param string $json Response body from the TopoMojo API.
     * @param int|null $expected Expected limit.
     * @param string $expectedpath Endpoint the lookup should request.
     * @param string|null $debugging Debugging notice expected, if any.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('gamespace_limit_response_provider')]
    public function test_get_gamespace_limit_response_shapes(
        bool $apikey,
        string $json,
        ?int $expected,
        string $expectedpath,
        ?string $debugging
    ) {
        $this->resetAfterTest();
        set_config('topomojoapiurl', 'https://topomojo.example.test/api', 'topomojo');
        set_config('enableapikey', $apikey ? 1 : 0, 'topomojo');
        set_config('enablemanagername', $apikey ? 1 : 0, 'topomojo');
        set_config('managername', $apikey ? 'Moodle Manager' : '', 'topomojo');
        set_config('apikey', $apikey ? 'test-api-key' : '', 'topomojo');

        $client = new class ($json) {
            /** @var string Canned response body. */
            private string $json;

            /** @var string|null Last URL requested. */
            public ?string $url = null;

            /**
             * Store the canned response.
             *
             * @param string $json Response body.
             */
            public function __construct(string $json) {
                $this->json = $json;
            }

            /**
             * Return the OAuth user info.
             *
             * @return array
             */
            public function get_userinfo() {
                return ['idnumber' => 'abc'];
            }

            /**
             * Record the URL and return the canned response.
             *
             * @param string $url Request URL.
             * @return string
             */
            public function get($url) {
                $this->url = $url;
                return $this->json;
            }
        };

        $this->assertSame($expected, get_gamespace_limit($client));
        $this->assertSame('https://topomojo.example.test/api' . $expectedpath, $client->url);
        if ($debugging !== null) {
            $this->assertDebuggingCalled($debugging);
        } else {
            $this->assertDebuggingNotCalled();
        }
    }

    /**
     * Responses from /user/{id} (a single user) and /users?Term= (a list of users).
     *
     * @return array
     */
    public static function gamespace_limit_response_provider(): array {
        return [
            'user object' => [false, '{"id":"abc","gamespaceLimit":2}', 2, '/user/abc', null],
            'user object, unlimited' => [false, '{"id":"abc","gamespaceLimit":0}', 0, '/user/abc', null],
            'user object without a limit' => [false, '{"id":"abc"}', null, '/user/abc', 'gamespaceLimit not found in response'],
            'user list' => [true, '[{"id":"abc","name":"Moodle Manager","gamespaceLimit":3}]', 3,
                '/users?Term=Moodle+Manager', null],
            'user list with a partial name match first' => [
                true,
                '[{"id":"x","name":"Moodle Manager Test","gamespaceLimit":1},'
                    . '{"id":"abc","name":"Moodle Manager","gamespaceLimit":3}]',
                3,
                '/users?Term=Moodle+Manager',
                null,
            ],
            'user list without the manager' => [true, '[{"id":"x","name":"Moodle Manager Test","gamespaceLimit":1}]',
                null, '/users?Term=Moodle+Manager', 'gamespaceLimit not found in response'],
            'response that is not a user' => [true, '"Unauthorized"', null, '/users?Term=Moodle+Manager',
                'Could not decode JSON response'],
            'empty user list' => [true, '[]', null, '/users?Term=Moodle+Manager', 'gamespaceLimit not found in response'],
        ];
    }

    /**
     * Test setup function with API key enabled and set.
     */
    public function test_setup_with_apikey(): void {
        $this->resetAfterTest();

        // Set config for API key.
        set_config('enableapikey', 1, 'topomojo');
        set_config('apikey', 'test-api-key-12345', 'topomojo');

        $client = setup();

        $this->assertInstanceOf(\curl::class, $client);
    }

    /**
     * Test setup function with API key enabled but not set.
     */
    public function test_setup_with_apikey_not_set(): void {
        $this->resetAfterTest();

        // Enable API key but don't set it.
        set_config('enableapikey', 1, 'topomojo');
        set_config('apikey', '', 'topomojo');

        $client = setup();

        $this->assertNull($client);
        $this->assertDebuggingCalled('TopoMojo API key is enabled but not set in config.');
    }

    /**
     * Test setup function with API key disabled and no OAuth.
     */
    public function test_setup_without_apikey_or_oauth(): void {
        $this->resetAfterTest();

        // Disable API key and OAuth.
        set_config('enableapikey', 0, 'topomojo');
        set_config('enableoauth', 0, 'topomojo');

        $client = setup();

        $this->assertNull($client);
        $this->assertDebuggingCalled('OAuth2 issuer not set and API key is disabled.');
    }

    /**
     * Test setup function with OAuth enabled but no issuer ID.
     */
    public function test_setup_with_oauth_no_issuer(): void {
        $this->resetAfterTest();

        // Disable API key, enable OAuth but don't set issuer.
        set_config('enableapikey', 0, 'topomojo');
        set_config('enableoauth', 1, 'topomojo');
        set_config('issuerid', '', 'topomojo');

        $client = setup();

        $this->assertNull($client);
        $this->assertDebuggingCalled('OAuth2 issuer not set and API key is disabled.');
    }

    /**
     * Test setup function configuration priority (API key over OAuth).
     */
    public function test_setup_apikey_priority(): void {
        $this->resetAfterTest();

        // Set both API key and OAuth, API key should take priority.
        set_config('enableapikey', 1, 'topomojo');
        set_config('apikey', 'test-api-key', 'topomojo');
        set_config('enableoauth', 1, 'topomojo');
        set_config('issuerid', '123', 'topomojo');

        $client = setup();

        // Should return curl client because API key is set and has priority.
        $this->assertInstanceOf(\curl::class, $client);
    }

    /**
     * Test that setup returns correct client type.
     */
    public function test_setup_returns_curl_client(): void {
        $this->resetAfterTest();

        set_config('enableapikey', 1, 'topomojo');
        set_config('apikey', 'valid-api-key', 'topomojo');

        $client = setup();

        $this->assertNotNull($client);
        $this->assertInstanceOf(\curl::class, $client);
    }

    /**
     * Test invitation URL generation strips existing launchpoint parameters.
     */
    public function test_build_topomojo_invite_url_strips_existing_parameters(): void {
        $url = build_topomojo_invite_url(
            'https://topomojo.example/?t=ticket&g=gamespace',
            'invite-code'
        );

        $this->assertSame('https://topomojo.example/?c=invite-code', $url);
    }

    /**
     * Test invitation URL generation preserves a deployment path.
     */
    public function test_build_topomojo_invite_url_preserves_launchpoint_path(): void {
        $url = build_topomojo_invite_url(
            'https://topomojo.example/lp/?t=ticket&g=gamespace',
            'invite code'
        );

        // moodle_url percent-encodes query values, so a space becomes %20. A '+' would only be
        // correct for form encoding, not for a URL query component.
        $this->assertSame('https://topomojo.example/lp/?c=invite%20code', $url);
    }

    /**
     * Test the launch page URL keeps TopoMojo's launch address and swaps in the fresh ticket.
     */
    public function test_build_topomojo_launchpoint_url_replaces_the_expired_ticket(): void {
        $url = build_topomojo_launchpoint_url(
            'https://topomojo.example/lp?t=expired&g=gamespace-1',
            'fresh',
            'gamespace-1'
        );

        $this->assertSame('https://topomojo.example/lp?t=fresh&g=gamespace-1', $url);
    }

    /**
     * Test the launch page URL falls back to the TopoMojo Base URL when nothing was stored.
     */
    public function test_build_topomojo_launchpoint_url_falls_back_to_configured_base_url(): void {
        $this->resetAfterTest();
        set_config('topomojobaseurl', 'https://topomojo.example', 'topomojo');

        $this->assertSame(
            'https://topomojo.example/lp/?t=fresh&g=gamespace-1',
            build_topomojo_launchpoint_url('', 'fresh', 'gamespace-1')
        );
    }

    /**
     * Test lookup returns the stored launchpoint URL for a gamespace.
     */
    public function test_get_topomojo_gamespace_launchpoint_url(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $topomojo = $this->getDataGenerator()->create_module('topomojo', ['course' => $course->id]);
        $user = $this->getDataGenerator()->create_user();
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_topomojo');

        $generator->create_attempt($topomojo, $user, [
            'eventid' => 'gamespace-id',
            'launchpointurl' => 'https://topomojo.example/?t=ticket',
        ]);

        $this->assertSame(
            'https://topomojo.example/?t=ticket',
            get_topomojo_gamespace_launchpoint_url('gamespace-id')
        );
    }

    /**
     * Test lookup returns null when no attempt exists for a gamespace.
     */
    public function test_get_topomojo_gamespace_launchpoint_url_returns_null(): void {
        $this->resetAfterTest();

        $this->assertNull(get_topomojo_gamespace_launchpoint_url('missing-gamespace'));
    }

    /**
     * Test invitation URL generation falls back to the configured base URL.
     */
    public function test_build_topomojo_invite_url_falls_back_to_configured_base_url(): void {
        $this->resetAfterTest();
        set_config('topomojobaseurl', 'https://topomojo.example', 'topomojo');

        $this->assertSame(
            'https://topomojo.example/lp/?c=invite-code',
            build_topomojo_invite_url('', 'invite-code')
        );
    }

    /**
     * Read the private options of a \curl instance.
     *
     * @param \curl $client Client to inspect.
     * @return array The cURL options in force.
     */
    private function curl_options(\curl $client): array {
        $options = \Closure::bind(
            static function (\curl $client): array {
                return (array) $client->options;
            },
            null,
            \curl::class
        );
        return $options($client);
    }

    /**
     * The API key must not travel over a connection nobody has authenticated.
     */
    public function test_the_api_client_verifies_the_peer_certificate(): void {
        $this->resetAfterTest();

        // What \curl hands out by default, and what the helper is for: verification off,
        // no request timeout at all, and up to ten redirects replaying the headers.
        $client = new \curl();
        $this->assertSame(0, $this->curl_options($client)['CURLOPT_SSL_VERIFYPEER']);

        topomojo_configure_api_client($client);

        $options = $this->curl_options($client);
        $this->assertSame(1, $options['CURLOPT_SSL_VERIFYPEER']);
        $this->assertSame(2, $options['CURLOPT_SSL_VERIFYHOST']);
    }

    /**
     * TopoMojo is called while pages render and from cron, so the calls are bounded.
     */
    public function test_the_api_client_requests_are_time_bounded(): void {
        $this->resetAfterTest();
        $client = new \curl();

        $this->assertArrayNotHasKey('CURLOPT_TIMEOUT', $this->curl_options($client));

        topomojo_configure_api_client($client);

        $options = $this->curl_options($client);
        $this->assertSame(TOPOMOJO_API_CONNECT_TIMEOUT, $options['CURLOPT_CONNECTTIMEOUT']);
        $this->assertSame(TOPOMOJO_API_TIMEOUT, $options['CURLOPT_TIMEOUT']);
    }

    /**
     * A redirect would carry x-api-key to the host that asked for it, because the header
     * filter core applies on a cross-host redirect only matches Authorization.
     */
    public function test_an_api_key_client_does_not_follow_redirects(): void {
        $this->resetAfterTest();

        $bearer = topomojo_configure_api_client(new \curl());
        $this->assertSame(1, $this->curl_options($bearer)['CURLOPT_FOLLOWLOCATION']);

        $apikey = topomojo_configure_api_client(new \curl(), true);
        $this->assertSame(0, $this->curl_options($apikey)['CURLOPT_FOLLOWLOCATION']);
    }

    /**
     * And setup() is where that happens, so no caller has to remember to.
     */
    public function test_setup_returns_a_configured_api_key_client(): void {
        $this->resetAfterTest();
        set_config('enableapikey', 1, 'topomojo');
        set_config('apikey', 'test-api-key-12345', 'topomojo');

        $options = $this->curl_options(setup());

        $this->assertSame(1, $options['CURLOPT_SSL_VERIFYPEER']);
        $this->assertSame(2, $options['CURLOPT_SSL_VERIFYHOST']);
        $this->assertSame(TOPOMOJO_API_CONNECT_TIMEOUT, $options['CURLOPT_CONNECTTIMEOUT']);
        $this->assertSame(TOPOMOJO_API_TIMEOUT, $options['CURLOPT_TIMEOUT']);
        $this->assertSame(0, $options['CURLOPT_FOLLOWLOCATION']);
    }

    /**
     * A failed setup() returns null, and configuring that must not fatal.
     */
    public function test_configuring_a_missing_client_is_harmless(): void {
        $this->resetAfterTest();

        $this->assertNull(topomojo_configure_api_client(null));
        $this->assertFalse(topomojo_configure_api_client(false));
    }

    /**
     * Test the gamespace lookup finds an attempt through the TEXT eventid column.
     */
    public function test_get_attempt_by_gamespace(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $topomojo = $this->getDataGenerator()->create_module('topomojo', ['course' => $course->id]);
        $user = $this->getDataGenerator()->create_user();
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_topomojo');
        $gamespaceid = 'a1b2c3d4-0000-4000-8000-000000000001';
        $attempt = $generator->create_attempt($topomojo, $user, ['eventid' => $gamespaceid]);
        $generator->create_attempt($topomojo, $user, ['eventid' => 'a1b2c3d4-0000-4000-8000-000000000002']);

        $found = topomojo_get_attempt_by_gamespace($gamespaceid);

        $this->assertEquals($attempt->id, $found->id);
        $this->assertEquals($gamespaceid, $found->eventid);
    }

    /**
     * Test the gamespace lookup returns only the fields asked for.
     */
    public function test_get_attempt_by_gamespace_returns_requested_fields(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $topomojo = $this->getDataGenerator()->create_module('topomojo', ['course' => $course->id]);
        $user = $this->getDataGenerator()->create_user();
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_topomojo');
        $generator->create_attempt($topomojo, $user, ['eventid' => 'gamespace-id']);

        $found = topomojo_get_attempt_by_gamespace('gamespace-id', 'topomojoid');

        $this->assertEquals(['topomojoid' => $topomojo->id], (array)$found);
    }

    /**
     * Test the gamespace lookup returns false when no attempt has the gamespace.
     */
    public function test_get_attempt_by_gamespace_returns_false_when_missing(): void {
        $this->resetAfterTest();

        $this->assertFalse(topomojo_get_attempt_by_gamespace('missing-gamespace'));
    }

    /**
     * Test the gamespace lookup tolerates more than one attempt on the same gamespace.
     */
    public function test_get_attempt_by_gamespace_tolerates_duplicates(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $topomojo = $this->getDataGenerator()->create_module('topomojo', ['course' => $course->id]);
        $user = $this->getDataGenerator()->create_user();
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_topomojo');
        $generator->create_attempt($topomojo, $user, ['eventid' => 'gamespace-id']);
        $generator->create_attempt($topomojo, $user, ['eventid' => 'gamespace-id']);

        $this->assertNotFalse(topomojo_get_attempt_by_gamespace('gamespace-id'));
    }

    /**
     * Test the attempt check matches on activity, user and gamespace together.
     */
    public function test_user_has_gamespace_attempt(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $topomojo = $this->getDataGenerator()->create_module('topomojo', ['course' => $course->id]);
        $other = $this->getDataGenerator()->create_module('topomojo', ['course' => $course->id]);
        $user = $this->getDataGenerator()->create_user();
        $otheruser = $this->getDataGenerator()->create_user();
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_topomojo');
        $generator->create_attempt($topomojo, $user, ['eventid' => 'gamespace-id']);

        $this->assertTrue(topomojo_user_has_gamespace_attempt($topomojo->id, $user->id, 'gamespace-id'));
        $this->assertFalse(topomojo_user_has_gamespace_attempt($topomojo->id, $user->id, 'other-gamespace'));
        $this->assertFalse(topomojo_user_has_gamespace_attempt($topomojo->id, $otheruser->id, 'gamespace-id'));
        $this->assertFalse(topomojo_user_has_gamespace_attempt($other->id, $user->id, 'gamespace-id'));
    }

    /**
     * Test the console ticket gate finds only the caller's own running lab.
     */
    public function test_get_live_attempt_for_gamespace(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $topomojo = $this->getDataGenerator()->create_module('topomojo', ['course' => $course->id]);
        $user = $this->getDataGenerator()->create_user();
        $otheruser = $this->getDataGenerator()->create_user();
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_topomojo');
        $open = $generator->create_attempt($topomojo, $user, ['eventid' => 'gamespace-id']);
        $generator->create_attempt($topomojo, $user, [
            'eventid' => 'finished-gamespace',
            'state' => topomojo_attempt::FINISHED,
            'endtime' => time() - 60,
        ]);
        // Submitting the questions finishes the attempt but leaves the lab running until its end time.
        $submitted = $generator->create_attempt($topomojo, $user, [
            'eventid' => 'submitted-gamespace',
            'state' => topomojo_attempt::FINISHED,
            'endtime' => time() + 600,
        ]);
        $generator->create_attempt($topomojo, $user, [
            'eventid' => 'abandoned-gamespace',
            'state' => topomojo_attempt::ABANDONED,
        ]);
        // An attempt that never reached TopoMojo stores an empty gamespace ID.
        $generator->create_attempt($topomojo, $user, ['eventid' => '']);

        $attempt = topomojo_get_live_attempt_for_gamespace($user->id, 'gamespace-id');
        $this->assertNotFalse($attempt);
        $this->assertEquals($open->id, $attempt->id);
        $attempt = topomojo_get_live_attempt_for_gamespace($user->id, 'submitted-gamespace');
        $this->assertNotFalse($attempt, 'a submitted attempt whose lab is still running keeps its consoles');
        $this->assertEquals($submitted->id, $attempt->id);

        // Another user's gamespace, a gamespace with no attempt, and ended labs are refused.
        $this->assertFalse(topomojo_get_live_attempt_for_gamespace($otheruser->id, 'gamespace-id'));
        $this->assertFalse(topomojo_get_live_attempt_for_gamespace($user->id, 'other-gamespace'));
        $this->assertFalse(topomojo_get_live_attempt_for_gamespace($user->id, 'finished-gamespace'));
        $this->assertFalse(topomojo_get_live_attempt_for_gamespace($user->id, 'abandoned-gamespace'));
        $this->assertFalse(topomojo_get_live_attempt_for_gamespace($user->id, ''));
    }

    /**
     * Test the legacy console ticket only goes to an in-progress attempt.
     *
     * Ending a lab early finishes the attempt and keeps its future end time. A legacy ticket is
     * Moodle's own TopoMojo account, which TopoMojo does not check against the gamespace, so a
     * finished attempt must not get one.
     */
    public function test_get_live_attempt_for_gamespace_legacy_requires_in_progress(): void {
        $this->resetAfterTest();
        set_config('legacyconsoleticket', 1, 'topomojo');

        $course = $this->getDataGenerator()->create_course();
        $topomojo = $this->getDataGenerator()->create_module('topomojo', ['course' => $course->id]);
        $user = $this->getDataGenerator()->create_user();
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_topomojo');
        $open = $generator->create_attempt($topomojo, $user, ['eventid' => 'gamespace-id']);
        $generator->create_attempt($topomojo, $user, [
            'eventid' => 'ended-gamespace',
            'state' => topomojo_attempt::FINISHED,
            'endtime' => time() + 600,
        ]);

        $attempt = topomojo_get_live_attempt_for_gamespace($user->id, 'gamespace-id');
        $this->assertNotFalse($attempt);
        $this->assertEquals($open->id, $attempt->id);
        $this->assertFalse(topomojo_get_live_attempt_for_gamespace($user->id, 'ended-gamespace'));
    }

    /**
     * Test a console ticket is allowed for the owner of a running lab who can view the activity.
     */
    public function test_require_console_ticket_access_allows_owner(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $topomojo = $this->getDataGenerator()->create_module('topomojo', ['course' => $course->id]);
        $user = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->getDataGenerator()->get_plugin_generator('mod_topomojo')
            ->create_attempt($topomojo, $user, ['eventid' => 'gamespace-id']);
        $this->setUser($user);

        $cm = topomojo_require_console_ticket_access('gamespace-id');

        $this->assertNotFalse($cm);
        $this->assertEquals($topomojo->cmid, $cm->id);
    }

    /**
     * Test a console ticket is refused for a gamespace the user has no running lab for.
     */
    public function test_require_console_ticket_access_refuses_other_gamespace(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $topomojo = $this->getDataGenerator()->create_module('topomojo', ['course' => $course->id]);
        $owner = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $classmate = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_topomojo');
        $generator->create_attempt($topomojo, $owner, ['eventid' => 'gamespace-id']);
        $generator->create_attempt($topomojo, $classmate, ['eventid' => 'classmate-gamespace']);
        $this->setUser($classmate);

        $this->assertFalse(topomojo_require_console_ticket_access('gamespace-id'));
    }

    /**
     * Test a console ticket is refused once the owner is no longer enrolled in the course.
     */
    public function test_require_console_ticket_access_requires_enrolment(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $topomojo = $this->getDataGenerator()->create_module('topomojo', ['course' => $course->id]);
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->get_plugin_generator('mod_topomojo')
            ->create_attempt($topomojo, $user, ['eventid' => 'gamespace-id']);
        $this->setUser($user);

        $this->expectException(\require_login_exception::class);
        topomojo_require_console_ticket_access('gamespace-id');
    }

    /**
     * Test a console ticket is refused when the owner can no longer view the activity.
     */
    public function test_require_console_ticket_access_requires_view_capability(): void {
        global $DB;
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $topomojo = $this->getDataGenerator()->create_module('topomojo', ['course' => $course->id]);
        $user = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->getDataGenerator()->get_plugin_generator('mod_topomojo')
            ->create_attempt($topomojo, $user, ['eventid' => 'gamespace-id']);
        $studentrole = $DB->get_field('role', 'id', ['shortname' => 'student'], MUST_EXIST);
        assign_capability(
            'mod/topomojo:view',
            CAP_PROHIBIT,
            $studentrole,
            \context_module::instance($topomojo->cmid)->id,
            true
        );
        $this->setUser($user);

        // Course module info hides an activity from users without its :view capability, so
        // require_login refuses it before require_capability is reached.
        $this->expectException(\require_login_exception::class);
        topomojo_require_console_ticket_access('gamespace-id');
    }

    /**
     * Build a curl stand-in that records the POSTed URL and answers with the given status and body.
     *
     * @param int $status HTTP status to report.
     * @param string $body Response body.
     * @return object
     */
    private function ticket_client(int $status, string $body) {
        return new class ($status, $body) {
            /** @var array Response info, as curl reports it. */
            public $info;
            /** @var string|null The URL requested. */
            public $url = null;
            /** @var string|null The HTTP method used. */
            public $method = null;
            /** @var string Response body. */
            private $body;

            /**
             * Constructor.
             *
             * @param int $status HTTP status.
             * @param string $body Response body.
             */
            public function __construct(int $status, string $body) {
                $this->info = ['http_code' => $status];
                $this->body = $body;
            }

            /**
             * Record the URL and return the body.
             *
             * @param string $url Request URL.
             * @return string
             */
            public function post($url) {
                $this->method = 'POST';
                $this->url = $url;
                return $this->body;
            }

            /**
             * Record a GET, which get_ticket() must not make.
             *
             * @param string $url Request URL.
             * @return string
             */
            public function get($url) {
                $this->method = 'GET';
                $this->url = $url;
                return $this->body;
            }
        };
    }

    /**
     * Test the ticket is minted for the gamespace's player, not for Moodle's own account.
     */
    public function test_get_ticket(): void {
        $this->resetAfterTest();
        set_config('topomojoapiurl', 'https://topomojo.example.test/api', 'topomojo');

        $client = $this->ticket_client(200, '{"ticket":"one-time-ticket"}');

        $this->assertSame(
            'one-time-ticket',
            get_ticket($client, 'gamespace-1', '0f8fad5b-d9cb-469f-a165-70867728950e')
        );
        $this->assertSame('POST', $client->method);
        $this->assertSame(
            'https://topomojo.example.test/api/gamespace/gamespace-1/ticket?subjectId=0f8fad5b-d9cb-469f-a165-70867728950e',
            $client->url
        );
    }

    /**
     * Test a ticket TopoMojo refuses comes back as null.
     *
     * TopoMojo refuses when the subject is not one of the gamespace's players, when the gamespace has
     * ended, and when Moodle's account is not an administrator.
     */
    public function test_get_ticket_refused(): void {
        $this->resetAfterTest();
        set_config('topomojoapiurl', 'https://topomojo.example.test/api', 'topomojo');

        foreach ([400, 403, 404] as $status) {
            $client = $this->ticket_client($status, '{"message":"ResourceNotFound"}');
            $this->assertNull(get_ticket($client, 'gamespace-1', 'subject-1'));
            $this->assertDebuggingCalled();
        }

        // A 200 without a ticket is not a ticket.
        $this->assertNull(get_ticket($this->ticket_client(200, '{}'), 'gamespace-1', 'subject-1'));
    }

    /**
     * Test the console ticket is for the user's own player unless the legacy setting is on.
     */
    public function test_get_console_ticket_uses_the_player_route_by_default(): void {
        $this->resetAfterTest();
        set_config('topomojoapiurl', 'https://topomojo.example.test/api', 'topomojo');
        $user = $this->getDataGenerator()->create_user();
        $subjectid = \mod_topomojo\local\player_identity::subject_id($user);

        $client = $this->ticket_client(200, '{"ticket":"player-ticket"}');

        $this->assertSame('player-ticket', topomojo_get_console_ticket($client, 'gamespace-1', $user));
        $this->assertSame('POST', $client->method);
        $this->assertSame(
            'https://topomojo.example.test/api/gamespace/gamespace-1/ticket?subjectId=' . $subjectid,
            $client->url
        );
    }

    /**
     * Test the legacy setting asks for a ticket for Moodle's own account, for TopoMojo before 2.13.0.
     */
    public function test_get_console_ticket_legacy_setting_uses_the_user_ticket_route(): void {
        $this->resetAfterTest();
        set_config('topomojoapiurl', 'https://topomojo.example.test/api', 'topomojo');
        set_config('legacyconsoleticket', 1, 'topomojo');
        $user = $this->getDataGenerator()->create_user();

        $client = $this->ticket_client(200, '{"ticket":"moodle-ticket"}');

        $this->assertSame('moodle-ticket', topomojo_get_console_ticket($client, 'gamespace-1', $user));
        $this->assertSame('GET', $client->method);
        $this->assertSame('https://topomojo.example.test/api/user/ticket', $client->url);
    }

    /**
     * Test a refused legacy ticket comes back as null.
     */
    public function test_get_legacy_ticket_refused(): void {
        $this->resetAfterTest();
        set_config('topomojoapiurl', 'https://topomojo.example.test/api', 'topomojo');

        $this->assertNull(get_legacy_ticket($this->ticket_client(401, '')));
        $this->assertDebuggingCalled();
        $this->assertNull(get_legacy_ticket($this->ticket_client(200, '{}')));
    }

    /**
     * Test a console ticket is refused, not an error, when the attempt's activity is gone.
     */
    public function test_require_console_ticket_access_refuses_missing_activity(): void {
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $topomojo = $this->getDataGenerator()->create_module('topomojo', ['course' => $course->id]);
        $user = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $missing = (object) ['id' => $topomojo->id + 1000, 'workspaceid' => ''];
        $this->getDataGenerator()->get_plugin_generator('mod_topomojo')
            ->create_attempt($missing, $user, ['eventid' => 'gamespace-id']);
        $this->setUser($user);

        $this->assertFalse(topomojo_require_console_ticket_access('gamespace-id'));
    }

    /**
     * Maximum Active Labs blocks at the limit, and 0 means no limit.
     *
     * @param int $activelabs
     * @param int $maxactivelabs
     * @param bool $expected
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('active_lab_limit_provider')]
    public function test_active_lab_limit_reached(int $activelabs, int $maxactivelabs, bool $expected): void {
        $this->assertSame($expected, topomojo_active_lab_limit_reached($activelabs, $maxactivelabs));
    }

    /**
     * Data provider for test_active_lab_limit_reached.
     *
     * @return array
     */
    public static function active_lab_limit_provider(): array {
        return [
            'unlimited, nothing running' => [0, 0, false],
            'unlimited, many running' => [25, 0, false],
            'below the limit' => [1, 2, false],
            'at the limit' => [2, 2, true],
            'above the limit' => [3, 2, true],
        ];
    }

    /**
     * A client that answers GET /gamespace/{id} from a map of canned gamespaces.
     *
     * @param array $gamespaces gamespace arrays keyed by id
     * @return object
     */
    private function gamespace_client(array $gamespaces): object {
        return new class ($gamespaces) {
            /** @var array Canned gamespaces keyed by id. */
            private array $gamespaces;

            /**
             * Store the canned gamespaces.
             *
             * @param array $gamespaces Gamespaces keyed by id.
             */
            public function __construct(array $gamespaces) {
                $this->gamespaces = $gamespaces;
            }

            /**
             * Return the gamespace the URL names.
             *
             * @param string $url Request URL.
             * @return string
             */
            public function get($url) {
                return json_encode($this->gamespaces[basename($url)]);
            }
        };
    }

    /**
     * Test that user_events() finds the user's gamespaces by their subject id only, once each.
     */
    public function test_user_events_matches_the_subject_id_once(): void {
        $this->resetAfterTest();
        set_config('topomojoapiurl', 'https://topomojo.example.test/api', 'topomojo');
        $user = $this->getDataGenerator()->create_user(['email' => 'alice@agency-a.example']);
        $this->setUser($user);
        $subjectid = \mod_topomojo\local\player_identity::subject_id($user);

        $client = $this->gamespace_client([
            'gs-mine' => ['id' => 'gs-mine', 'players' => [['subjectId' => $subjectid]]],
            'gs-email-prefix' => ['id' => 'gs-email-prefix', 'players' => [['subjectId' => 'alice']]],
            'gs-twice' => ['id' => 'gs-twice', 'players' => [['subjectId' => $subjectid], ['subjectId' => $subjectid]]],
        ]);
        $events = [['id' => 'gs-mine'], ['id' => 'gs-email-prefix'], ['id' => 'gs-twice']];

        $ids = array_column(user_events($client, $events), 'id');

        $this->assertSame(['gs-mine', 'gs-twice'], $ids);
    }

    /**
     * Test that a gamespace with no player list does not hide the user's later gamespaces.
     */
    public function test_user_events_skips_a_gamespace_with_no_players(): void {
        $this->resetAfterTest();
        set_config('topomojoapiurl', 'https://topomojo.example.test/api', 'topomojo');
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $sub = \mod_topomojo\local\player_identity::subject_id($user);

        $client = $this->gamespace_client([
            'gs-empty' => ['id' => 'gs-empty'],
            'gs-mine' => ['id' => 'gs-mine', 'players' => [['subjectId' => $sub]]],
        ]);

        $ids = array_column(user_events($client, [['id' => 'gs-empty'], ['id' => 'gs-mine']]), 'id');

        $this->assertDebuggingCalled('no players for this event gs-empty');
        $this->assertSame(['gs-mine'], $ids);
    }
}
