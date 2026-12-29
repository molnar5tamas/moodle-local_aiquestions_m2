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

namespace local_aiquestions_m2\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy API implementation for the AI Text to questions generator plugin.
 *
 * @package     local_aiquestions_m2
 * @category    privacy
 * @copyright   2023 Ruthy Salomon <ruthy.salomon@gmail.com> , Yedidia Klein <yedidia@openapp.co.il>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Describe the personal data stored or sent by this plugin.
     *
     * @param collection $collection The collection to add the items to.
     * @return collection The updated collection.
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_aiquestions_m2', [
            'course' => 'privacy:metadata:local_aiquestions_m2:course',
            'userid' => 'privacy:metadata:local_aiquestions_m2:userid',
            'numoftries' => 'privacy:metadata:local_aiquestions_m2:numoftries',
            'tries' => 'privacy:metadata:local_aiquestions_m2:tries',
            'uniqid' => 'privacy:metadata:local_aiquestions_m2:uniqid',
            'gift' => 'privacy:metadata:local_aiquestions_m2:gift',
            'success' => 'privacy:metadata:local_aiquestions_m2:success',
            'timecreated' => 'privacy:metadata:local_aiquestions_m2:timecreated',
            'timemodified' => 'privacy:metadata:local_aiquestions_m2:timemodified',
        ], 'privacy:metadata:local_aiquestions_m2');

        $collection->add_external_location_link('aiservice', [
            'text' => 'privacy:metadata:aiservice:text',
            'numofquestions' => 'privacy:metadata:aiservice:numofquestions',
        ], 'privacy:metadata:aiservice');

        // The prompt is sent through the Moodle AI subsystem.
        $collection->add_subsystem_link('core_ai', [], 'privacy:metadata:core_ai');

        // The generated questions are saved in the question bank.
        $collection->add_subsystem_link('core_question', [], 'privacy:metadata:core_question');

        return $collection;
    }

    /**
     * Get the list of contexts that contain data of the given user.
     *
     * @param int $userid The user to search.
     * @return contextlist The list of course contexts.
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();

        $sql = "SELECT ctx.id
                  FROM {context} ctx
                  JOIN {local_aiquestions_m2} r ON r.course = ctx.instanceid
                 WHERE ctx.contextlevel = :contextlevel
                   AND r.userid = :userid";

        $contextlist->add_from_sql($sql, [
            'contextlevel' => CONTEXT_COURSE,
            'userid' => $userid,
        ]);

        return $contextlist;
    }

    /**
     * Get the list of users who have data in the given context.
     *
     * @param userlist $userlist The userlist to add the users to.
     * @return void
     */
    public static function get_users_in_context(userlist $userlist): void {
        $context = $userlist->get_context();
        if (!$context instanceof \context_course) {
            return;
        }

        $sql = "SELECT userid
                  FROM {local_aiquestions_m2}
                 WHERE course = :courseid";

        $userlist->add_from_sql('userid', $sql, ['courseid' => $context->instanceid]);
    }

    /**
     * Export the data of a user in the approved contexts.
     *
     * @param approved_contextlist $contextlist The approved contexts.
     * @return void
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;

        $userid = $contextlist->get_user()->id;

        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof \context_course) {
                continue;
            }

            $records = $DB->get_records('local_aiquestions_m2', [
                'course' => $context->instanceid,
                'userid' => $userid,
            ], 'timecreated, id');

            if (!$records) {
                continue;
            }

            $requests = [];
            foreach ($records as $record) {
                $requests[] = (object) [
                    'course' => $record->course,
                    'userid' => transform::user($record->userid),
                    'numoftries' => $record->numoftries,
                    'tries' => $record->tries,
                    'uniqid' => $record->uniqid,
                    'gift' => $record->gift,
                    'success' => $record->success,
                    'timecreated' => transform::datetime($record->timecreated),
                    'timemodified' => transform::datetime($record->timemodified),
                ];
            }

            writer::with_context($context)->export_data(
                [get_string('pluginname', 'local_aiquestions_m2')],
                (object) ['requests' => $requests]
            );
        }
    }

    /**
     * Delete the data of all users in the given context.
     *
     * @param \context $context The context to delete from.
     * @return void
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;

        if (!$context instanceof \context_course) {
            return;
        }

        $DB->delete_records('local_aiquestions_m2', ['course' => $context->instanceid]);
    }

    /**
     * Delete the data of a user in the approved contexts.
     *
     * @param approved_contextlist $contextlist The approved contexts.
     * @return void
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;

        $userid = $contextlist->get_user()->id;

        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof \context_course) {
                continue;
            }

            $DB->delete_records('local_aiquestions_m2', [
                'course' => $context->instanceid,
                'userid' => $userid,
            ]);
        }
    }

    /**
     * Delete the data of multiple users in a single context.
     *
     * @param approved_userlist $userlist The approved context and users.
     * @return void
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        global $DB;

        $context = $userlist->get_context();
        $userids = $userlist->get_userids();
        if (!$context instanceof \context_course || empty($userids)) {
            return;
        }

        [$insql, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $params['courseid'] = $context->instanceid;

        $DB->delete_records_select('local_aiquestions_m2', "course = :courseid AND userid $insql", $params);
    }
}
