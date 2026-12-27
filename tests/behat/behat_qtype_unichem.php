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

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.
require_once(__DIR__ . '/../../../../../lib/behat/behat_base.php');

use Behat\Mink\Exception\ExpectationException;

/**
 * Steps for drawing areas.
 *
 * @package    qtype_unichem
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_qtype_unichem extends behat_base {
    /**
     * Find the address of a page for steps such as: I am on the "quiz1" "qtype_unichem > Typical mistakes" page.
     *
     * @param string $type Page: "Typical mistakes" is the report of a quiz.
     * @param string $identifier ID number of the quiz.
     * @return moodle_url
     */
    protected function resolve_page_instance_url(string $type, string $identifier): moodle_url {
        if (strtolower($type) !== 'typical mistakes') {
            throw new Exception("Unrecognised page type '$type'.");
        }
        $cm = $this->get_course_module_for_identifier($identifier) ?? throw new Exception("There is no quiz '$identifier'.");
        return new moodle_url('/question/type/unichem/mistakes.php', ['id' => $cm->id]);
    }

    /**
     * Drag with the mouse between two places. The drawing changes meanwhile, so its parts cannot be named.
     *
     * @When /^I drag from "(?P<from>\d+,\d+)" to "(?P<to>\d+,\d+)" in drawing area "(?P<number>\d+)"$/
     * @param string $from Place in pixels from the top left corner of the drawing, as "x,y".
     * @param string $to Place where the mouse button is released.
     * @param string $number Number of the drawing area on the page, from 1.
     */
    public function i_drag_in_drawing_area(string $from, string $to, string $number): void {
        $xpath = "(//div[contains(concat(' ', @class, ' '), ' uch-area ')])[$number]";
        $this->find('xpath_element', $xpath);
        $driver = $this->getSession()->getDriver()->getWebDriver();
        $area = $driver->findElement(\Facebook\WebDriver\WebDriverBy::xpath($xpath));
        $driver->executeScript('arguments[0].scrollIntoView({block: "center"});', [$area]);
        // Offsets count from the middle of the element.
        $size = $area->getSize();
        $move = static function (string $place) use ($area, $size): array {
            [$x, $y] = array_map('intval', explode(',', $place));
            return [$area, $x - intdiv($size->getWidth(), 2), $y - intdiv($size->getHeight(), 2)];
        };
        $driver->action()->moveToElement(...$move($from))->clickAndHold()->moveToElement(...$move($to))->release()->perform();
        $this->wait_for_pending_js();
    }

    /**
     * Ends the session of the person, as a timeout does, while the page stays open.
     *
     * @When /^the session behind the chemistry page ends$/
     */
    public function the_session_ends(): void {
        global $CFG;
        $this->getSession()->setCookie('MoodleSession' . $CFG->sessioncookie, null);
    }

    /**
     * Empties the storage of the tab, as Moodle does at a new login since version 5.3.
     *
     * @When /^the browser tab forgets the chemistry page$/
     */
    public function the_tab_forgets(): void {
        $this->execute_script('window.sessionStorage.clear();');
    }

    /**
     * Makes the copies of answers newer than now, as if somebody had corrected a clock that was fast.
     *
     * @When /^the clock of the computer is set back by "(?P<hours>\d+)" hours on the chemistry page$/
     * @param string $hours Hours.
     */
    public function the_clock_is_set_back(string $hours): void {
        $this->execute_script("window.qtypeclock = false;
            const change = (data) => {
                data.time += $hours * 3600000;
                return data;
            };
            Object.keys(sessionStorage).filter((key) => /^qtype_unichem.*[|]/.test(key)).forEach((key) => {
                const data = JSON.parse(sessionStorage.getItem(key));
                if (data.time) {
                    sessionStorage.setItem(key, JSON.stringify(change(data)));
                }
            });
            const request = indexedDB.open('qtype_unichem', 1);
            request.onsuccess = () => {
                const transaction = request.result.transaction('answers', 'readwrite');
                transaction.objectStore('answers').openCursor().onsuccess = (event) => {
                    const cursor = event.target.result;
                    if (cursor) {
                        change(cursor.value.data);
                        cursor.update(cursor.value);
                        cursor.continue();
                    }
                };
                transaction.oncomplete = () => {
                    request.result.close();
                    window.qtypeclock = true;
                };
            };");
        if (!$this->getSession()->wait(self::get_timeout() * 1000, 'window.qtypeclock')) {
            throw new ExpectationException('The copies in the browser could not be changed.', $this->getSession());
        }
    }

    /**
     * Empties the first answer of an attempt that is open, as if the student did it on another device.
     *
     * @Given /^"(?P<username>[^"]*)" empties the chemistry answer on another device(?P<auto> without leaving the page)?$/
     * @param string $username Username.
     * @param string $auto Not empty if the quiz only saves the answer automatically.
     */
    public function empties_the_answer_elsewhere(string $username, string $auto = ''): void {
        global $DB;
        $userid = $DB->get_field('user', 'id', ['username' => $username], MUST_EXIST);
        $attemptid = $DB->get_field('quiz_attempts', 'id', ['userid' => $userid, 'state' => 'inprogress'], MUST_EXIST);
        $attempt = \mod_quiz\quiz_attempt::create($attemptid);
        if ($auto === '') {
            $attempt->process_submitted_actions(time(), false, [1 => ['answer' => '']]);
            return;
        }
        $usage = \question_engine::load_questions_usage_by_activity($attempt->get_uniqueid());
        $usage->process_autosave(1, ['answer' => ''], time());
        \question_engine::save_questions_usage_by_activity($usage);
    }

    /**
     * Checks that the browser keeps no copy of an answer.
     *
     * @Then /^the browser should have no copies of chemistry answers$/
     */
    public function the_browser_has_no_copies(): void {
        // The page deletes them shortly after it has loaded.
        $this->execute_script("const count = () => {
            const request = indexedDB.open('qtype_unichem', 1);
            request.onupgradeneeded = () => request.result.createObjectStore('answers');
            request.onsuccess = () => {
                const found = request.result.transaction('answers').objectStore('answers').count();
                found.onsuccess = () => {
                    window.qtypecopies = found.result
                        + Object.keys(sessionStorage).filter((key) => /^qtype_unichem.*[|]/.test(key)).length;
                    request.result.close();
                    setTimeout(count, 100);
                };
            };
        };
        count();");
        if (!$this->getSession()->wait(self::get_timeout() * 1000, 'window.qtypecopies === 0')) {
            $count = json_encode($this->evaluate_script('window.qtypecopies'));
            throw new ExpectationException('Copies in the browser: ' . $count, $this->getSession());
        }
    }

    /**
     * Presses a button when the session is over, and checks that the page stays with a message.
     *
     * Everything is one step: Behat takes an open message about an error for a failure of the step.
     *
     * @When /^I press "(?P<button>[^"]*)" after the session of the chemistry page has ended$/
     * @param string $button Text of the button.
     */
    public function i_press_after_the_session_has_ended(string $button): void {
        $this->the_session_ends();
        $this->find_button($button)->click();
        $message = $this->find('css', '.moodle-dialogue-exception');
        if (!str_contains($message->getText(), get_string('servicerequireslogin', 'webservice'))) {
            throw new ExpectationException('Another message: ' . $message->getText(), $this->getSession());
        }
        $this->find('css', '.moodle-dialogue-exception .closebutton')->click();
        // Moodle removes the closed window from the page a moment later.
        $this->ensure_element_does_not_exist('.moodle-dialogue-exception', 'css_element');
    }
}
