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

namespace enrol_slxdapproval\output;

use moodle_url;
use renderer_base;

/**
 * Introduction of a management page: an optional description and links to the related pages.
 *
 * @package    enrol_slxdapproval
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class page_links implements \renderable, \templatable {
    /** @var array Links: [moodle_url, text] pairs. */
    protected array $links;

    /** @var string Description shown before the links. */
    protected string $description;

    /**
     * Constructor.
     *
     * @param array $links list of [moodle_url, text] pairs
     * @param string $description optional description (plain text or trusted HTML of a language string)
     */
    public function __construct(array $links, string $description = '') {
        $this->links = $links;
        $this->description = $description;
    }

    /**
     * Data for the template.
     *
     * @param renderer_base $output
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $links = [];
        foreach (array_values($this->links) as $i => [$url, $text]) {
            $links[] = ['url' => (new moodle_url($url))->out(false), 'text' => $text, 'first' => $i === 0];
        }
        return [
            'description' => $this->description,
            'hasdescription' => $this->description !== '',
            'links' => $links,
            'haslinks' => !empty($links),
        ];
    }
}
