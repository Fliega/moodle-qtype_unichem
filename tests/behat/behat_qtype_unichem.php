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
}
