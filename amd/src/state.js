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
 * Code for checking questions generation state.
 *
 * @module      local_aiquestions_m2/state
 * @copyright   2023 Ruthy Salomon <ruthy.salomon@gmail.com> , Yedidia Klein <yedidia@openapp.co.il>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define(['jquery', 'core/ajax', 'core/templates', 'core/notification'], function($, Ajax, Templates, Notification) {
    // Load the state of the questions generation every 20 seconds.
    var intervalId = setInterval(function() {
        checkState(intervalId);
    }, 20000);

    /**
     * Render a template and put the result inside the given element.
     *
     * @param {String} template The template name.
     * @param {Object} context The template context.
     * @param {String} selector The selector of the target element.
     * @return {void}
     */
    function renderInto(template, context, selector) {
        Templates.render(template, context).then(function(html, js) {
            // This also notifies the filters (e.g. MathJax) about the new content.
            Templates.replaceNodeContents(selector, html, js);
            return true;
        }).catch(Notification.exception);
    }

    /**
     * Check the state of the questions generation.
     *
     * @param {Number} intervalId The interval id.
     * @return {void}
     */
    function checkState(intervalId) {
        var userid = $("#local_aiquestions_m2_userid").text().trim();
        var uniqid = $("#local_aiquestions_m2_uniqid").text().trim();
        var promises = Ajax.call([{
            methodname: 'local_aiquestions_m2_check_state',
            args: {
                userid: userid,
                uniqid: uniqid
            }
        }]);

        promises[0].then(function(response) {
            var state = response[0];
            var finished = state.success != '';

            // If questions are ready (or failed), show the result message.
            if (finished) {
                // Stop checking the state.
                clearInterval(intervalId);

                var questions = JSON.parse(state.success);
                // A value of "0" means no question was created after all the tries.
                var error = state.success == "0" ? state.tries : '';
                var courseid = $("#local_aiquestions_m2_courseid").data('courseid') || M.cfg.courseId;

                renderInto('local_aiquestions_m2/success', {
                    success: questions,
                    wwwroot: M.cfg.wwwroot,
                    error: error,
                    single: Object.keys(questions).length == 1,
                    courseid: courseid
                }, '#local_aiquestions_m2_success');
            }

            // Show info if exists.
            if (state.tries !== null) {
                // If the questions are ready, show 100%.
                var percent = finished ? 100 : Math.round((state.tries / state.numoftries) * 100);
                renderInto('local_aiquestions_m2/info', {
                    tries: state.tries,
                    numoftries: state.numoftries,
                    percent: percent
                }, '#local_aiquestions_m2_info');
            }
            return true;
        }).catch(Notification.exception);
    }
});
