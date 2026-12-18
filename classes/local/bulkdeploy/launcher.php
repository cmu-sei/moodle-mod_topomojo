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
 * Launches a batch of bulk deployment gamespaces and waits for them to become ready.
 *
 * @package    mod_topomojo
 * @copyright  2024 Carnegie Mellon University
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_topomojo\local\bulkdeploy;

defined('MOODLE_INTERNAL') || die();

/**
 * Drives one batch of bulk-deploy work: launch all gamespaces concurrently,
 * then poll until all are ready (or the wait ceiling fires).
 *
 * Stateless; one instance can be reused for multiple batches.
 * @package mod_topomojo
 */
class launcher {
    /**
     * Question managers built for attempt creation, keyed by topomojo id. Building one constructs a
     * whole \mod_topomojo\topomojo (which touches $PAGE and loads every question), so it is done
     * once per activity rather than once per user in the batch.
     *
     * A value of false records that construction already failed, so a batch of 30 users does not
     * retry it 30 times.
     *
     * @var array<int, \mod_topomojo\questionmanager|false>
     */
    private array $questionmanagers = [];

    /**
     * Variants whose questions have already been checked this run, keyed "topomojoid:variant".
     * The check can reach TopoMojo to import a missing variant, so it must not repeat per user.
     *
     * @var array<string, true>
     */
    private array $ensuredvariants = [];

    /**
     * Constructor.
     *
     * @param job_repository $repo Job data access.
     * @param curl_multi_client $client HTTP client.
     * @param string $apibaseurl TopoMojo API base URL.
     * @param array $authheaders Headers that authenticate each request.
     * @param int $requesttimeout Per-request cURL timeout, in seconds.
     * @param int $pollintervalsec Sleep between poll cycles, in seconds.
     * @param int $waitceilingsec Longest wait per batch, in seconds.
     */
    public function __construct(
        /** @var job_repository Job data access. */
        private job_repository $repo,
        /** @var curl_multi_client HTTP client. */
        private curl_multi_client $client,
        /** @var string TopoMojo API base URL. */
        private string $apibaseurl,
        /** @var array Headers that authenticate each request. */
        private array $authheaders,
        /** @var int Per-request cURL timeout, in seconds. */
        private int $requesttimeout,
        /** @var int Sleep between poll cycles, in seconds. */
        private int $pollintervalsec,
        /** @var int Longest wait per batch, in seconds. */
        private int $waitceilingsec
    ) {
    }

    /**
     * Launches a batch of users' gamespaces and waits for them to become ready.
     *
     * @param int $jobid
     * @param array $batch each entry: ['rowid' => int, 'user' => stdClass]
     * @param \stdClass $topomojo activity record
     */
    public function run_batch(int $jobid, array $batch, \stdClass $topomojo): void {
        $launchresults = $this->launch_phase($batch, $topomojo);
        $this->wait_phase($launchresults, $topomojo, $batch);
    }

    /**
     * Returns the subset of $batch whose POSTs succeeded — these need polling.
     *
     * The launch page URL is kept from here because only the registration response carries it:
     * the readiness poll does not.
     *
     * @param array $batch Each entry: ['rowid' => int, 'user' => stdClass].
     * @param \stdClass $topomojo The activity record.
     * @return array each entry: ['rowid' => int, 'gamespaceid' => string, 'launchpointurl' => string]
     */
    private function launch_phase(array $batch, \stdClass $topomojo): array {
        $apicalls = [];
        $apicallindex = [];
        foreach ($batch as $entry) {
            $rowid = $entry['rowid'];
            $user = $entry['user'];
            $payload = payload_builder::build($topomojo->workspaceid, $topomojo, $user);
            $apicalls[] = [
                'method'  => 'POST',
                'url'     => $this->apibaseurl . '/gamespace',
                'headers' => array_merge(['Content-Type: application/json'], $this->authheaders),
                'body'    => json_encode($payload),
                'timeout' => $this->requesttimeout,
            ];
            $apicallindex[] = $rowid;
        }
        if (!$apicalls) {
            return [];
        }

        $responses = $this->client->execute($apicalls);
        $launched = [];
        foreach ($responses as $i => $resp) {
            $rowid = $apicallindex[$i];
            if ($resp->errno === 28) {
                $this->repo->set_user_status($rowid, user_status::FAILED, 'timeout starting gamespace');
                continue;
            }
            if ($resp->httpcode === 403) {
                // TopoMojo answers an empty 403 when Moodle's account isn't an administrator
                // or can't use the workspace, so name both instead of passing on the blank body.
                $message = 'HTTP 403: ' . get_string('deployforbidden', 'topomojo');
                $this->repo->set_user_status($rowid, user_status::FAILED, $message);
                continue;
            }
            if ($resp->httpcode !== 200) {
                $body = $this->trim_for_message($resp->body);
                $this->repo->set_user_status($rowid, user_status::FAILED, "HTTP {$resp->httpcode}: $body");
                continue;
            }
            $decoded = json_decode($resp->body);
            if (!is_object($decoded) || empty($decoded->id)) {
                $this->repo->set_user_status($rowid, user_status::FAILED, 'malformed response');
                continue;
            }
            $this->repo->set_user_status($rowid, user_status::LAUNCHED, null, (string) $decoded->id);
            $launched[] = [
                'rowid' => $rowid,
                'gamespaceid' => (string) $decoded->id,
                'launchpointurl' => (string) ($decoded->launchpointUrl ?? ''),
            ];
        }
        return $launched;
    }

    /**
     * Polls the launched gamespaces until each is ready, or the wait ceiling passes.
     *
     * Rows are marked ready, or failed on timeout, and an attempt is created for each ready user.
     *
     * @param array $launched Each entry: ['rowid' => int, 'gamespaceid' => string, 'launchpointurl' => string].
     * @param \stdClass $topomojo The activity record.
     * @param array $batch Each entry: ['rowid' => int, 'user' => stdClass].
     * @return void
     */
    private function wait_phase(array $launched, \stdClass $topomojo, array $batch): void {
        global $DB;
        if (!$launched) {
            return;
        }

        // Build a map of rowid -> user for looking up user info. A batch entry can carry a user
        // object without an id; the consumer below already tolerates a missing value, so read it
        // defensively rather than raising an "undefined property" notice on the way there.
        $useridmap = [];
        foreach ($batch as $entry) {
            $useridmap[$entry['rowid']] = $entry['user']->id ?? null;
        }

        $start = $this->now();
        $remaining = $launched;
        $laststatus = [];

        while ($remaining) {
            // Drop rows whose status was changed externally (e.g. cancelled from the
            // management page) before issuing more polls. Avoids overwriting their
            // status when the wait ceiling fires.
            $remaining = $this->drop_externally_mutated($remaining);
            if (!$remaining) {
                return;
            }

            $requests = [];
            $reqindex = [];
            foreach ($remaining as $entry) {
                $requests[] = [
                    'method'  => 'GET',
                    'url'     => $this->apibaseurl . '/gamespace/' . $entry['gamespaceid'],
                    'headers' => $this->authheaders,
                    'timeout' => $this->requesttimeout,
                ];
                $reqindex[] = $entry;
            }
            $responses = $this->client->execute($requests);

            // Re-check after the GETs return: a cancellation may have landed while
            // requests were in flight. Build a map and skip writing to those rows.
            $currentstatuses = $this->repo->get_user_statuses(array_map(
                fn($e) => $e['rowid'],
                $reqindex
            ));

            $stillpending = [];
            foreach ($responses as $i => $resp) {
                $entry = $reqindex[$i];
                // External terminal states (CANCELLED, etc.) win over what we observed.
                if (($currentstatuses[$entry['rowid']] ?? null) !== user_status::LAUNCHED) {
                    continue;
                }
                $laststatus[$entry['gamespaceid']] = $this->extract_state($resp->body);
                if ($resp->httpcode === 200) {
                    $decoded = json_decode($resp->body);
                    if (
                        is_object($decoded)
                        && !empty($decoded->isActive)
                        && !empty($decoded->vms)
                        && is_array($decoded->vms)
                    ) {
                        $this->repo->set_user_status($entry['rowid'], user_status::READY);
                        // Create attempt record for the user.
                        $userid = $useridmap[$entry['rowid']] ?? null;
                        if ($userid) {
                            $this->create_attempt_for_user(
                                $userid,
                                $topomojo,
                                $decoded,
                                $entry['gamespaceid'],
                                $entry['launchpointurl'] ?? ''
                            );
                        }
                        continue;
                    }
                }
                $stillpending[] = $entry;
            }

            if (!$stillpending) {
                return;
            }

            if (($this->now() - $start) >= $this->waitceilingsec) {
                foreach ($stillpending as $entry) {
                    $last = $laststatus[$entry['gamespaceid']] ?? 'unknown';
                    $this->repo->set_user_status(
                        $entry['rowid'],
                        user_status::FAILED,
                        "timeout waiting for VMs (last seen state: $last)"
                    );
                }
                return;
            }

            $remaining = $stillpending;
            if ($this->pollintervalsec > 0) {
                $this->sleep_seconds($this->pollintervalsec);
            }
        }
    }

    /**
     * Filters $remaining to entries whose DB status is still LAUNCHED. Anything
     * else (CANCELLED via management page, or any other external change) is dropped.
     *
     * @param array $remaining each entry: ['rowid' => int, 'gamespaceid' => string]
     * @return array
     */
    private function drop_externally_mutated(array $remaining): array {
        if (!$remaining) {
            return [];
        }
        $statuses = $this->repo->get_user_statuses(array_map(fn($e) => $e['rowid'], $remaining));
        $kept = [];
        foreach ($remaining as $entry) {
            if (($statuses[$entry['rowid']] ?? null) === user_status::LAUNCHED) {
                $kept[] = $entry;
            }
        }
        return $kept;
    }

    /**
     * Gets the current time. Tests override this.
     *
     * @return int Unix timestamp.
     */
    protected function now(): int {
        return time();
    }

    /**
     * Sleeps. Tests override this.
     *
     * @param int $seconds How long to sleep.
     * @return void
     */
    protected function sleep_seconds(int $seconds): void {
        sleep($seconds);
    }

    /**
     * Shortens a response body to fit an error message.
     *
     * @param string $body The response body.
     * @return string The body, cut to 200 bytes with an ellipsis if longer.
     */
    private function trim_for_message(string $body): string {
        $body = trim($body);
        return strlen($body) > 200 ? substr($body, 0, 197) . '...' : $body;
    }

    /**
     * Summarises a gamespace response as "active|inactive,vms-ready|no-vms", or "no-json".
     *
     * @param string $body The response body.
     * @return string The summary.
     */
    private function extract_state(string $body): string {
        $decoded = json_decode($body);
        if (!is_object($decoded)) {
            return 'no-json';
        }
        $active = !empty($decoded->isActive) ? 'active' : 'inactive';
        $vms = !empty($decoded->vms) ? 'vms-ready' : 'no-vms';
        return "$active,$vms";
    }

    /**
     * Creates an attempt record for a successfully deployed gamespace.
     * @param int $userid
     * @param \stdClass $topomojo activity record
     * @param \stdClass $gamespace decoded gamespace response from TopoMojo API
     * @param string $gamespaceid the id returned by the launch, used when the poll omits it
     * @param string $launchpointurl the launch page URL the launch returned, used when the poll omits it
     */
    private function create_attempt_for_user(
        int $userid,
        \stdClass $topomojo,
        \stdClass $gamespace,
        string $gamespaceid,
        string $launchpointurl = ''
    ): void {
        global $DB;

        // Check if user already has an open attempt for this activity.
        $existing = $DB->get_record('topomojo_attempts', [
            'topomojoid' => $topomojo->id,
            'userid' => $userid,
            'state' => \mod_topomojo\topomojo_attempt::INPROGRESS,
        ]);

        if ($existing) {
            // User already has an open attempt, don't create duplicate.
            return;
        }

        // Record the variant TopoMojo actually deployed, as topomojo::init_attempt() does: the
        // API reports it 0-based, the column is 1-based. Without this every bulk-deployed attempt
        // is variant 0, so a workspace with per-variant questions grades against the wrong set.
        $variant = isset($gamespace->variant)
            ? ((int) $gamespace->variant + 1)
            : (int) $topomojo->variant;

        // Build the attempt through topomojo_attempt rather than inserting a row directly, so it
        // gets a question usage. A hand-built insert leaves questionusageid at its column default
        // of 0, and nothing creates one later: challenge.php only ever loads an existing usage. The
        // student is then shown "There are no challenge questions to review" and graded 0 on an
        // activity that has questions.
        $attempt = $this->new_attempt_object($topomojo, $variant);

        $attempt->topomojoid = $topomojo->id;
        $attempt->userid = $userid;
        // Prefer the id the launch handed us over re-reading it from the poll body: gamespace
        // isolation resolves a user's lab through this column (see #67), so it must not end up null
        // just because the poll response left the field out.
        $attempt->eventid = $gamespace->id ?? $gamespaceid;
        $attempt->workspaceid = $topomojo->workspaceid;
        // The lab link (launch.php) is built from this with a fresh ticket, so it needs the launch
        // page address TopoMojo gave at registration; the poll body never carries it.
        $attempt->launchpointurl = !empty($gamespace->launchpointUrl) ? $gamespace->launchpointUrl : $launchpointurl;
        $attempt->state = \mod_topomojo\topomojo_attempt::INPROGRESS;
        $attempt->preview = 0; // Bulk deploy is never preview.
        $attempt->timestart = time();
        $attempt->timemodified = time();
        $attempt->timefinish = null;
        $attempt->endtime = $this->resolve_endtime($topomojo, $gamespace);
        $attempt->variant = $variant;
        $attempt->score = 0;

        if ($attempt instanceof \mod_topomojo\topomojo_attempt) {
            $attempt->save();
            return;
        }

        $DB->insert_record('topomojo_attempts', $attempt);
    }

    /**
     * Returns an object to populate and persist for a newly deployed gamespace.
     *
     * Normally a \mod_topomojo\topomojo_attempt, whose constructor creates the question usage for
     * the deployed variant; save() then writes its id to questionusageid. Falls back to a plain
     * stdClass for the caller to insert directly if that cannot be set up — the VMs are already
     * running by this point, so a failure here must not cost the user their attempt record. They
     * end up where every bulk-deployed attempt used to be: no questions, but a usable lab.
     *
     * @param \stdClass $topomojo activity record
     * @param int $variant the deployed variant, 1-based
     * @return \mod_topomojo\topomojo_attempt|\stdClass
     */
    private function new_attempt_object(\stdClass $topomojo, int $variant) {
        $questionmanager = $this->question_manager($topomojo);
        if (!$questionmanager) {
            return new \stdClass();
        }

        try {
            $object = $questionmanager->gettopomojo();

            // Mirror init_attempt(): a variant whose questions were never imported would otherwise
            // produce an empty layout, and an attempt with no questions all over again. No need to
            // refresh the manager afterwards — get_questions_for_variant() queries the database on
            // every call, which is why the interactive path gets away with the same ordering.
            //
            // Caught separately from the usage below: importing reaches out to TopoMojo, and a
            // workspace with no challenge at all makes get_challenge() throw. That must not cost us
            // the usage — an activity whose questions are already imported never gets here, and one
            // whose import fails is no worse off than with an empty usage.
            $key = $topomojo->id . ':' . $variant;
            if (!isset($this->ensuredvariants[$key])) {
                $this->ensuredvariants[$key] = true;
                try {
                    $object->ensure_variant_questions_exist($variant);
                } catch (\Throwable $e) {
                    debugging(
                        "bulk deploy could not import questions for topomojo {$topomojo->id} "
                            . "variant $variant: " . $e->getMessage(),
                        DEBUG_DEVELOPER
                    );
                }
            }

            return new \mod_topomojo\topomojo_attempt(
                $questionmanager,
                null,
                $object->getcontext(),
                $variant
            );
        } catch (\Throwable $e) {
            debugging(
                "bulk deploy could not build a question usage for topomojo {$topomojo->id} "
                    . "variant $variant: " . $e->getMessage(),
                DEBUG_DEVELOPER
            );
            return new \stdClass();
        }
    }

    /**
     * Question manager for an activity, built once per launcher instance and cached.
     *
     * @param \stdClass $topomojo activity record
     * @return \mod_topomojo\questionmanager|null null if it could not be constructed
     */
    private function question_manager(\stdClass $topomojo): ?\mod_topomojo\questionmanager {
        if (array_key_exists($topomojo->id, $this->questionmanagers)) {
            return $this->questionmanagers[$topomojo->id] ?: null;
        }

        global $DB;
        try {
            $course = $DB->get_record('course', ['id' => $topomojo->course], '*', MUST_EXIST);
            $cm = get_coursemodule_from_instance('topomojo', $topomojo->id, $course->id, false, MUST_EXIST);
            // Same construction close_attempts uses from cron: no page url, so topomojo skips the
            // renderer init that needs a request context.
            $object = new \mod_topomojo\topomojo($cm, $course, $topomojo);
            $manager = new \mod_topomojo\questionmanager($object, $object->renderer);
        } catch (\Throwable $e) {
            debugging(
                "bulk deploy could not load the question manager for topomojo {$topomojo->id}: "
                    . $e->getMessage(),
                DEBUG_DEVELOPER
            );
            $this->questionmanagers[$topomojo->id] = false;
            return null;
        }

        $this->questionmanagers[$topomojo->id] = $manager;
        return $manager;
    }

    /**
     * Works out when a bulk-deployed attempt should expire.
     *
     * topomojo_attempts.endtime is NOT NULL with no default, so an absent or unparseable
     * expirationTime cannot simply be stored as null - that rejects the whole insert and fails the
     * job. Nor can it be stored as 0: close_attempts closes everything whose endtime is in the
     * past, so 0 would reap the attempt on the next cron run.
     *
     * @param \stdClass $topomojo activity record
     * @param \stdClass $gamespace the gamespace as TopoMojo reported it
     * @return int a unix timestamp, never null
     */
    private function resolve_endtime(\stdClass $topomojo, \stdClass $gamespace): int {
        $expiry = empty($gamespace->expirationTime) ? false : strtotime($gamespace->expirationTime);
        if ($expiry !== false) {
            return $expiry;
        }

        // Fall back to the window we asked for via the payload's maxMinutes. A duration of 0 means
        // no limit was requested, so put the attempt beyond the reach of close_attempts instead.
        $duration = (int) $topomojo->duration;
        return time() + ($duration > 0 ? $duration : YEARSECS);
    }
}
