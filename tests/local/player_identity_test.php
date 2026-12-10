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
 * Tests for the player_identity class.
 *
 * @package    mod_topomojo
 * @copyright  2026 Carnegie Mellon University
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_topomojo\local;

/**
 * Tests for the identity a Moodle user plays a gamespace as.
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_topomojo\local\player_identity::class)]
final class player_identity_test extends \advanced_testcase {
    /** @var string A Keycloak-style subject id. */
    const SUB = '3f2b8c1e-9d4a-4e7b-a1c2-5f6e7d8c9b0a';

    public function test_uuid_v5_matches_the_rfc_algorithm(): void {
        // Python: uuid.uuid5(uuid.NAMESPACE_DNS, 'python.org').
        $this->assertSame(
            '886313e1-3b8a-5372-9b90-0c9aee199e5d',
            player_identity::uuid_v5('6ba7b810-9dad-11d1-80b4-00c04fd430c8', 'python.org')
        );
    }

    public function test_oauth2_user_with_a_uuid_idnumber_uses_the_keycloak_sub(): void {
        $this->resetAfterTest();
        set_config('field_lock_idnumber', 'locked', 'auth_oauth2');
        $user = (object) ['id' => 5, 'auth' => 'oauth2', 'idnumber' => self::SUB];

        $this->assertSame(self::SUB, player_identity::subject_id($user));
    }

    /**
     * Users whose idnumber is not trusted as a Keycloak sub get the generated id.
     *
     * @param string $auth auth plugin
     * @param string $idnumber idnumber
     * @param string $lock auth_oauth2 field_lock_idnumber setting
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('untrusted_idnumber_provider')]
    public function test_untrusted_idnumber_falls_back_to_a_generated_id(
        string $auth,
        string $idnumber,
        string $lock
    ): void {
        global $CFG;
        $this->resetAfterTest();
        set_config('field_lock_idnumber', $lock, 'auth_oauth2');
        $user = (object) ['id' => 5, 'auth' => $auth, 'idnumber' => $idnumber];

        $id = player_identity::subject_id($user);

        $this->assertSame(player_identity::uuid_v5(player_identity::NAMESPACE_UUID, $CFG->siteidentifier . '/5'), $id);
        $this->assertNotSame(self::SUB, $id);
    }

    /**
     * Auth and idnumber combinations that must not be sent as the subject id.
     *
     * @return array
     */
    public static function untrusted_idnumber_provider(): array {
        return [
            'manual account with a uuid idnumber' => ['manual', self::SUB, 'locked'],
            'oauth2 account with no idnumber' => ['oauth2', '', 'locked'],
            'oauth2 account with a free-text idnumber' => ['oauth2', 'student-42', 'locked'],
            'oauth2 account with an LDAP-federated sub' => ['oauth2', 'f:1a2b3c4d-0000-4000-8000-000000000000:alice', 'locked'],
            'oauth2 account with an upper-case uuid' => ['oauth2', strtoupper(self::SUB), 'locked'],
            'oauth2 account with a padded uuid' => ['oauth2', ' ' . self::SUB, 'locked'],
            'oauth2 account with a trailing newline' => ['oauth2', self::SUB . "\n", 'locked'],
            'user-editable idnumber' => ['oauth2', self::SUB, 'unlocked'],
            'idnumber editable while empty' => ['oauth2', self::SUB, 'unlockedifempty'],
        ];
    }

    public function test_idnumber_shared_by_two_accounts_is_not_trusted(): void {
        global $CFG;
        $this->resetAfterTest();
        set_config('field_lock_idnumber', 'locked', 'auth_oauth2');
        $generator = $this->getDataGenerator();
        $owner = $generator->create_user(['auth' => 'oauth2', 'idnumber' => self::SUB]);
        $copier = $generator->create_user(['auth' => 'oauth2', 'idnumber' => self::SUB]);

        foreach ([$owner, $copier] as $user) {
            $this->assertSame(
                player_identity::uuid_v5(player_identity::NAMESPACE_UUID, $CFG->siteidentifier . '/' . $user->id),
                player_identity::subject_id($user)
            );
        }
    }

    public function test_manual_account_copying_a_sub_does_not_change_the_owner(): void {
        $this->resetAfterTest();
        set_config('field_lock_idnumber', 'locked', 'auth_oauth2');
        $generator = $this->getDataGenerator();
        $owner = $generator->create_user(['auth' => 'oauth2', 'idnumber' => self::SUB]);
        $generator->create_user(['auth' => 'manual', 'idnumber' => self::SUB]);

        $this->assertSame(self::SUB, player_identity::subject_id($owner));
    }

    public function test_generated_ids_are_36_characters_and_unique_per_user(): void {
        $one = player_identity::subject_id((object) ['id' => 1]);
        $two = player_identity::subject_id((object) ['id' => 2]);

        $this->assertSame(36, strlen($one));
        $this->assertMatchesRegularExpression(player_identity::SUB_PATTERN, $one);
        $this->assertNotSame($one, $two);
        $this->assertSame($one, player_identity::subject_id((object) ['id' => 1]));
    }

    public function test_generated_ids_differ_between_sites(): void {
        global $CFG;
        $this->resetAfterTest();
        $before = player_identity::subject_id((object) ['id' => 1]);

        $CFG->siteidentifier = 'another-site';

        $this->assertNotSame($before, player_identity::subject_id((object) ['id' => 1]));
    }

    public function test_subject_name_is_the_full_name(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user(['firstname' => 'Alice', 'lastname' => 'Smith', 'username' => 'asmith']);

        $this->assertSame('Alice Smith', player_identity::subject_name($user));
    }

    public function test_subject_name_ignores_the_site_name_format(): void {
        global $CFG;
        $this->resetAfterTest();
        $CFG->fullnamedisplay = 'lastname, firstname';
        $user = (object) ['firstname' => 'Alice', 'lastname' => 'Smith', 'username' => 'asmith'];

        $this->assertSame('Alice Smith', player_identity::subject_name($user));
    }

    public function test_subject_name_falls_back_to_the_username(): void {
        $this->assertSame('asmith', player_identity::subject_name((object) ['username' => 'asmith']));
    }

    public function test_subject_name_is_cut_to_64_characters(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user(['firstname' => str_repeat('é', 50), 'lastname' => str_repeat('b', 50)]);

        $name = player_identity::subject_name($user);

        $this->assertSame(64, \core_text::strlen($name));
        $this->assertStringStartsWith(str_repeat('é', 50), $name);
    }
}
