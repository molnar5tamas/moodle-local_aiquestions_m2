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
 * Adhoc task for questions generation.
 *
 * @package     local_aiquestions_m2
 * @category    admin
 * @copyright   2023 Ruthy Salomon <ruthy.salomon@gmail.com> , Yedidia Klein <yedidia@openapp.co.il>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_aiquestions_m2\task;

/**
 * The question generator adhoc task.
 *
 * @package     local_aiquestions_m2
 * @category    admin
 */
class questions extends \core\task\adhoc_task {
    /**
     * Execute the task.
     *
     * @return void
     */
    public function execute() {
        global $DB;
        require_once(__DIR__ . '/../../locallib.php');

        $component = 'local_aiquestions_m2';
        $prefix = '[' . $component . '] ';

        // Read numoftries from settings (at least 1 try).
        $numoftries = max(1, (int) get_config($component, 'numoftries'));

        // Get the data from the task.
        $data = $this->get_custom_data();
        $courseid = $data->courseid;
        $category = $data->category ?? '';
        $userid = $data->userid;
        $uniqid = $data->uniqid;
        $numofquestions = $data->numofquestions;
        $addidentifier = $data->addidentifier;
        $customprefix = $data->customprefix ?? '';

        // Create the DB entry.
        $dbrecord = new \stdClass();
        $dbrecord->course = $courseid;
        $dbrecord->numoftries = $numoftries;
        $dbrecord->userid = $userid;
        $dbrecord->timecreated = time();
        $dbrecord->timemodified = time();
        $dbrecord->tries = 0;
        $dbrecord->uniqid = $uniqid;
        $dbrecord->gift = '';
        $dbrecord->success = '';
        $inserted = $DB->insert_record($component, $dbrecord);

        // Context used to format and clean the AI generated text.
        $context = \context_course::instance($courseid);

        $created = false;     // Array of created questions on success.
        $tries = 0;           // Number of tries made so far.
        $lasterror = '';      // Last error message (stored in DB when everything fails).

        mtrace($prefix . get_string('task_creating', $component));

        while (!$created && $tries < $numoftries) {
            $tries++;
            mtrace($prefix . get_string('task_try', $component, (object) [
                'try' => $tries,
                'max' => $numoftries,
            ]));

            // First update DB on tries, so the UI can show the progress.
            $DB->update_record($component, (object) [
                'id' => $inserted,
                'tries' => $tries,
                'timemodified' => time(),
            ]);

            // One failing try (even a PHP exception) must never kill the whole task.
            try {
                $questions = \local_aiquestions_m2_get_questions($data);

                // Error returned by the AI API.
                if (isset($questions->error)) {
                    $lasterror = (string) $questions->error;
                    mtrace($prefix . get_string('task_apierror', $component, $lasterror));

                    // A 400 error (e.g. text too long) will not get better by retrying.
                    $errorcode = $questions->errorcode ?? '';
                    if ($errorcode === 'badrequest' || preg_match('/^400\b/', $lasterror)) {
                        mtrace($prefix . get_string('error_nonretryable', $component));
                        break;
                    }
                    continue;
                }

                if (!property_exists($questions, 'text') || trim((string) $questions->text) === '') {
                    $lasterror = get_string('error_notext', $component);
                    mtrace($prefix . get_string('task_error', $component, $lasterror));
                    continue;
                }

                // Check gift format.
                if (!\local_aiquestions_m2_check_gift($questions->text)) {
                    $lasterror = get_string('error_gifinvalid', $component);
                    mtrace($prefix . get_string('task_error', $component, $lasterror));
                    continue;
                }

                // Create the questions, returns an array of objects of the created questions (or false).
                $result = \local_aiquestions_m2_create_questions(
                    $courseid,
                    $category,
                    $questions->text,
                    $numofquestions,
                    $userid,
                    $addidentifier,
                    $customprefix
                );

                if (empty($result)) {
                    $lasterror = get_string('error_nosave', $component);
                    mtrace($prefix . get_string('task_error', $component, $lasterror));
                    continue;
                }

                $success = [];
                foreach ($result as $question) {
                    // The text comes from an AI model, so it is untrusted. The template prints it
                    // unescaped, therefore it must be formatted and cleaned here.
                    $questiontext = format_text(
                        $question->questiontext,
                        $question->questiontextformat ?? FORMAT_HTML,
                        ['context' => $context, 'noclean' => false]
                    );

                    $success[] = [
                        'id' => $question->id,
                        'questiontext' => $questiontext,
                        'cmid' => (int) ($question->cmid ?? 0),
                    ];
                }
                $created = $result;

                mtrace($prefix . get_string('task_success', $component, count($success)));

                // Insert success creation info to DB.
                $DB->update_record($component, (object) [
                    'id' => $inserted,
                    'gift' => $questions->text,
                    'tries' => $tries,
                    'success' => json_encode($success),
                    'timemodified' => time(),
                ]);
            } catch (\Throwable $e) {
                $lasterror = get_class($e) . ': ' . $e->getMessage();
                mtrace($prefix . get_string('task_exception', $component, (object) [
                    'try' => $tries,
                    'error' => $lasterror,
                ]));
                // The loop is bounded by numoftries, so exceptions cannot cause endless retries.
            }
        }

        // If questions were not created, mark the request as failed.
        if (!$created) {
            $DB->update_record($component, (object) [
                'id' => $inserted,
                'tries' => $tries,
                'timemodified' => time(),
                'success' => 0,
                // The 'gift' column is not used on failure, so it carries the reason of the failure.
                'gift' => $lasterror,
            ]);
            mtrace($prefix . get_string('task_failed', $component, (object) [
                'tries' => $tries,
                'error' => $lasterror,
            ]));
        }
    }
}
