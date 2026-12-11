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
 * Privacy provider for local_playergames.
 *
 * @package    local_playergames
 * @copyright  2026 Jean Lúcio
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_playergames\privacy;

use context;
use context_system;
use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider: gamification data lives in the system context.
 *
 * @package    local_playergames
 * @copyright  2026 Jean Lúcio
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider,
    \core_privacy\local\request\user_preference_provider {
    /** @var string[] Tables holding personal data keyed by a userid column. */
    private const USER_TABLES = [
        'local_playergames_player_avatars',
        'local_playergames_player_profile',
        'local_playergames_streaks',
        'local_playergames_freeze_log',
        'local_playergames_daily_scores',
        'local_playergames_served_questions',
        'local_playergames_rounds',
        'local_playergames_battle_scores',
        'local_playergames_mission_progress',
        'local_playergames_user_achievements',
        'local_playergames_student_xp_monthly',
        'local_playergames_student_xp_cache',
        'local_playergames_activity_log',
        'local_playergames_season_summary',
    ];

    /**
     * Returns metadata describing the user data stored by this plugin.
     *
     * @param collection $collection The initialised collection to add items to.
     * @return collection The updated collection.
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_playergames_player_avatars', [
            'userid'          => 'privacy:metadata:local_playergames_player_avatars:userid',
            'bestlevel'       => 'privacy:metadata:local_playergames_player_avatars:bestlevel',
            'equipped_avatar' => 'privacy:metadata:local_playergames_player_avatars:equipped_avatar',
            'timecreated'     => 'privacy:metadata:local_playergames_player_avatars:timecreated',
            'timemodified'    => 'privacy:metadata:local_playergames_player_avatars:timemodified',
        ], 'privacy:metadata:local_playergames_player_avatars');

        $collection->add_database_table('local_playergames_student_xp_monthly', [
            'userid'       => 'privacy:metadata:local_playergames_student_xp_monthly:userid',
            'period'       => 'privacy:metadata:local_playergames_student_xp_monthly:period',
            'xp'           => 'privacy:metadata:local_playergames_student_xp_monthly:xp',
            'timecreated'  => 'privacy:metadata:local_playergames_student_xp_monthly:timecreated',
            'timemodified' => 'privacy:metadata:local_playergames_student_xp_monthly:timemodified',
        ], 'privacy:metadata:local_playergames_student_xp_monthly');

        $collection->add_database_table('local_playergames_student_xp_cache', [
            'userid'        => 'privacy:metadata:local_playergames_student_xp_cache:userid',
            'windowedxp'    => 'privacy:metadata:local_playergames_student_xp_cache:windowedxp',
            'showinranking' => 'privacy:metadata:local_playergames_student_xp_cache:showinranking',
            'timecreated'   => 'privacy:metadata:local_playergames_student_xp_cache:timecreated',
            'timemodified'  => 'privacy:metadata:local_playergames_student_xp_cache:timemodified',
        ], 'privacy:metadata:local_playergames_student_xp_cache');

        $collection->add_database_table('local_playergames_player_profile', [
            'userid'        => 'privacy:metadata:local_playergames_player_profile:userid',
            'seasonid'      => 'privacy:metadata:local_playergames_player_profile:seasonid',
            'xp'            => 'privacy:metadata:local_playergames_player_profile:xp',
            'level'         => 'privacy:metadata:local_playergames_player_profile:level',
            'showinranking' => 'privacy:metadata:local_playergames_player_profile:showinranking',
            'timecreated'   => 'privacy:metadata:local_playergames_player_profile:timecreated',
            'timemodified'  => 'privacy:metadata:local_playergames_player_profile:timemodified',
        ], 'privacy:metadata:local_playergames_player_profile');

        $collection->add_database_table('local_playergames_streaks', [
            'userid'           => 'privacy:metadata:local_playergames_streaks:userid',
            'currentstreak'    => 'privacy:metadata:local_playergames_streaks:currentstreak',
            'longeststreak'    => 'privacy:metadata:local_playergames_streaks:longeststreak',
            'freezesavailable' => 'privacy:metadata:local_playergames_streaks:freezesavailable',
            'lastactivedate'   => 'privacy:metadata:local_playergames_streaks:lastactivedate',
        ], 'privacy:metadata:local_playergames_streaks');

        $collection->add_database_table('local_playergames_freeze_log', [
            'userid'      => 'privacy:metadata:local_playergames_freeze_log:userid',
            'action'      => 'privacy:metadata:local_playergames_freeze_log:action',
            'amount'      => 'privacy:metadata:local_playergames_freeze_log:amount',
            'reason'      => 'privacy:metadata:local_playergames_freeze_log:reason',
            'timecreated' => 'privacy:metadata:local_playergames_freeze_log:timecreated',
        ], 'privacy:metadata:local_playergames_freeze_log');

        $collection->add_database_table('local_playergames_daily_scores', [
            'userid'     => 'privacy:metadata:local_playergames_daily_scores:userid',
            'gamedate'   => 'privacy:metadata:local_playergames_daily_scores:gamedate',
            'gametype'   => 'privacy:metadata:local_playergames_daily_scores:gametype',
            'completed'  => 'privacy:metadata:local_playergames_daily_scores:completed',
            'xpawarded'  => 'privacy:metadata:local_playergames_daily_scores:xpawarded',
            'attempts'   => 'privacy:metadata:local_playergames_daily_scores:attempts',
            'timeplayed' => 'privacy:metadata:local_playergames_daily_scores:timeplayed',
        ], 'privacy:metadata:local_playergames_daily_scores');

        $collection->add_database_table('local_playergames_rounds', [
            'userid'       => 'privacy:metadata:local_playergames_rounds:userid',
            'gamedate'     => 'privacy:metadata:local_playergames_rounds:gamedate',
            'gametype'     => 'privacy:metadata:local_playergames_rounds:gametype',
            'state'        => 'privacy:metadata:local_playergames_rounds:state',
            'timemodified' => 'privacy:metadata:local_playergames_rounds:timemodified',
        ], 'privacy:metadata:local_playergames_rounds');

        $collection->add_database_table('local_playergames_served_questions', [
            'userid'      => 'privacy:metadata:local_playergames_served_questions:userid',
            'gamedate'    => 'privacy:metadata:local_playergames_served_questions:gamedate',
            'gametype'    => 'privacy:metadata:local_playergames_served_questions:gametype',
            'source'      => 'privacy:metadata:local_playergames_served_questions:source',
            'sourceid'    => 'privacy:metadata:local_playergames_served_questions:sourceid',
            'timecreated' => 'privacy:metadata:local_playergames_served_questions:timecreated',
        ], 'privacy:metadata:local_playergames_served_questions');

        $collection->add_database_table('local_playergames_battle_scores', [
            'userid'           => 'privacy:metadata:local_playergames_battle_scores:userid',
            'seasonid'         => 'privacy:metadata:local_playergames_battle_scores:seasonid',
            'gamedate'         => 'privacy:metadata:local_playergames_battle_scores:gamedate',
            'bosshpdealt'      => 'privacy:metadata:local_playergames_battle_scores:bosshpdealt',
            'questionscorrect' => 'privacy:metadata:local_playergames_battle_scores:questionscorrect',
            'questionstotal'   => 'privacy:metadata:local_playergames_battle_scores:questionstotal',
            'victory'          => 'privacy:metadata:local_playergames_battle_scores:victory',
            'xpawarded'        => 'privacy:metadata:local_playergames_battle_scores:xpawarded',
            'duration'         => 'privacy:metadata:local_playergames_battle_scores:duration',
            'timeplayed'       => 'privacy:metadata:local_playergames_battle_scores:timeplayed',
        ], 'privacy:metadata:local_playergames_battle_scores');

        $collection->add_database_table('local_playergames_mission_progress', [
            'userid'        => 'privacy:metadata:local_playergames_mission_progress:userid',
            'missionid'     => 'privacy:metadata:local_playergames_mission_progress:missionid',
            'seasonid'      => 'privacy:metadata:local_playergames_mission_progress:seasonid',
            'currentvalue'  => 'privacy:metadata:local_playergames_mission_progress:currentvalue',
            'completed'     => 'privacy:metadata:local_playergames_mission_progress:completed',
            'timecompleted' => 'privacy:metadata:local_playergames_mission_progress:timecompleted',
            'timefirstcompleted' => 'privacy:metadata:local_playergames_mission_progress:timefirstcompleted',
        ], 'privacy:metadata:local_playergames_mission_progress');

        $collection->add_database_table('local_playergames_user_achievements', [
            'userid'        => 'privacy:metadata:local_playergames_user_achievements:userid',
            'achievementid' => 'privacy:metadata:local_playergames_user_achievements:achievementid',
            'timecreated'   => 'privacy:metadata:local_playergames_user_achievements:timecreated',
        ], 'privacy:metadata:local_playergames_user_achievements');

        $collection->add_database_table('local_playergames_activity_log', [
            'userid'      => 'privacy:metadata:local_playergames_activity_log:userid',
            'eventtype'   => 'privacy:metadata:local_playergames_activity_log:eventtype',
            'xpdelta'     => 'privacy:metadata:local_playergames_activity_log:xpdelta',
            'source'      => 'privacy:metadata:local_playergames_activity_log:source',
            'courseid'    => 'privacy:metadata:local_playergames_activity_log:courseid',
            'timecreated' => 'privacy:metadata:local_playergames_activity_log:timecreated',
        ], 'privacy:metadata:local_playergames_activity_log');

        $collection->add_database_table('local_playergames_season_summary', [
            'userid'       => 'privacy:metadata:local_playergames_season_summary:userid',
            'seasonid'     => 'privacy:metadata:local_playergames_season_summary:seasonid',
            'xp'           => 'privacy:metadata:local_playergames_season_summary:xp',
            'level'        => 'privacy:metadata:local_playergames_season_summary:level',
            'missionsdone' => 'privacy:metadata:local_playergames_season_summary:missionsdone',
            'finalrank'    => 'privacy:metadata:local_playergames_season_summary:finalrank',
            'rankedof'     => 'privacy:metadata:local_playergames_season_summary:rankedof',
            'isstaff'      => 'privacy:metadata:local_playergames_season_summary:isstaff',
            'showinhall'   => 'privacy:metadata:local_playergames_season_summary:showinhall',
            'timecreated'  => 'privacy:metadata:local_playergames_season_summary:timecreated',
        ], 'privacy:metadata:local_playergames_season_summary');

        // A cartridge is teaching content shared with every teacher of the site and kept when its
        // uploader leaves, so only the link to the uploader's account is personal data. Its name,
        // version, language, type, active flag and dates describe the content. The author column
        // is the credit printed on the cartridge: optional text typed when the cartridge is made or
        // read from the imported file, never filled from the account, and it travels with every
        // export of the cartridge like the author of any course material.
        $collection->add_database_table('local_playergames_cartridges', [
            'uploadedby' => 'privacy:metadata:local_playergames_cartridges:uploadedby',
        ], 'privacy:metadata:local_playergames_cartridges');

        $collection->add_user_preference(
            'local_playergames_gamification',
            'privacy:pref_gamification'
        );

        return $collection;
    }

    /**
     * Returns the system context if the user has any stored data.
     *
     * @param int $userid The user to search for.
     * @return contextlist The list of contexts containing the user's data.
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        global $DB;
        $contextlist = new contextlist();

        $hasdata = false;
        foreach (self::USER_TABLES as $table) {
            if ($DB->record_exists($table, ['userid' => $userid])) {
                $hasdata = true;
                break;
            }
        }
        if (!$hasdata) {
            $hasdata = $DB->record_exists('local_playergames_cartridges', ['uploadedby' => $userid]);
        }

        if ($hasdata) {
            $contextlist->add_system_context();
        }
        return $contextlist;
    }

    /**
     * Returns the users who have data within the given context.
     *
     * @param userlist $userlist The userlist to populate.
     * @return void
     */
    public static function get_users_in_context(userlist $userlist): void {
        if (!$userlist->get_context() instanceof context_system) {
            return;
        }
        foreach (self::USER_TABLES as $table) {
            $userlist->add_from_sql('userid', "SELECT userid FROM {{$table}}", []);
        }
        $userlist->add_from_sql(
            'uploadedby',
            "SELECT uploadedby FROM {local_playergames_cartridges}",
            []
        );
    }

    /**
     * Exports all stored personal data for the approved contexts.
     *
     * @param approved_contextlist $contextlist The approved contexts and user.
     * @return void
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;
        if (count($contextlist) === 0) {
            return;
        }
        $userid = $contextlist->get_user()->id;

        $hassystem = false;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof context_system) {
                $hassystem = true;
                break;
            }
        }
        if (!$hassystem) {
            return;
        }

        $context = context_system::instance();
        $writer  = writer::with_context($context);
        $root    = [get_string('pluginname', 'local_playergames')];

        foreach (self::USER_TABLES as $table) {
            $rows = $DB->get_records($table, ['userid' => $userid], 'id ASC');
            if (empty($rows)) {
                continue;
            }
            $data = array_values(array_map(fn($r): array => (array) $r, $rows));
            $writer->export_data(
                array_merge($root, [get_string('privacy:metadata:' . $table, 'local_playergames')]),
                (object) ['rows' => $data]
            );
        }

        $cartridges = $DB->get_records(
            'local_playergames_cartridges',
            ['uploadedby' => $userid],
            'id ASC',
            'id, name, version, language, timecreated'
        );
        if (!empty($cartridges)) {
            $data = array_values(array_map(fn($r): array => (array) $r, $cartridges));
            $writer->export_data(
                array_merge($root, [
                    get_string('privacy:metadata:local_playergames_cartridges', 'local_playergames'),
                ]),
                (object) ['rows' => $data]
            );
        }
    }

    /**
     * Deletes all personal data for all users in the given context.
     *
     * @param context $context The context to delete data within.
     * @return void
     */
    public static function delete_data_for_all_users_in_context(context $context): void {
        global $DB;
        if (!$context instanceof context_system) {
            return;
        }
        foreach (self::USER_TABLES as $table) {
            $DB->delete_records($table);
        }
        // Cartridges are shared content: keep them but drop the uploader link.
        $DB->set_field('local_playergames_cartridges', 'uploadedby', 0, []);
    }

    /**
     * Deletes all personal data for the user in the approved contexts.
     *
     * @param approved_contextlist $contextlist The approved contexts and user.
     * @return void
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        $hassystem = false;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof context_system) {
                $hassystem = true;
                break;
            }
        }
        if (!$hassystem) {
            return;
        }

        self::delete_user_rows((int) $contextlist->get_user()->id);
    }

    /**
     * Deletes every row the plugin keeps for one user and unlinks the cartridges they uploaded.
     *
     * Shared by the privacy deletion request and by the observer that clears a deleted account at once,
     * so a ranking never lists a name the site already deleted.
     *
     * @param int $userid The user whose rows go.
     * @return void
     */
    public static function delete_user_rows(int $userid): void {
        global $DB;
        if ($userid <= 0) {
            return;
        }
        foreach (self::USER_TABLES as $table) {
            $DB->delete_records($table, ['userid' => $userid]);
        }
        $DB->set_field('local_playergames_cartridges', 'uploadedby', 0, ['uploadedby' => $userid]);
    }

    /**
     * Deletes personal data for the approved users within the given context.
     *
     * @param approved_userlist $userlist The approved users and context.
     * @return void
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        global $DB;
        if (!$userlist->get_context() instanceof context_system) {
            return;
        }
        $userids = $userlist->get_userids();
        if (empty($userids)) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        foreach (self::USER_TABLES as $table) {
            $DB->delete_records_select($table, "userid {$insql}", $params);
        }
        $DB->set_field_select(
            'local_playergames_cartridges',
            'uploadedby',
            0,
            "uploadedby {$insql}",
            $params
        );
    }

    /**
     * Exports all user preferences for the given user.
     *
     * @param int $userid The user whose preferences are exported.
     * @return void
     */
    public static function export_user_preferences(int $userid): void {
        $prefs = [
            'local_playergames_gamification' => 'privacy:pref_gamification',
        ];
        foreach ($prefs as $prefname => $stringkey) {
            $value = get_user_preferences($prefname, null, $userid);
            if ($value !== null) {
                writer::with_context(
                    context_system::instance()
                )->export_user_preference(
                    'local_playergames',
                    $prefname,
                    $value,
                    get_string($stringkey, 'local_playergames')
                );
            }
        }
    }
}
