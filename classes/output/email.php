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

use renderer_base;

/**
 * Notification e-mail of a request, with the same layout as the other e-mails of the platform.
 *
 * The HTML version uses the template enrol_slxdapproval/email_html and the plain text version
 * enrol_slxdapproval/email_text. Both receive the same context, so a theme can lay them out in another way.
 *
 * @package    enrol_slxdapproval
 * @copyright  2026 Studio LXD
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class email implements \renderable, \templatable {
    /** @var string Default brand colour. */
    const DEFAULT_COLOR = '#0f6cbf';

    /** @var array Data of the e-mail. */
    protected array $data;

    /**
     * Constructor.
     *
     * @param array $data e-mail data:
     *  - type: message type (newrequest, approved, denied or suspended)
     *  - heading: title
     *  - body: plain text body (paragraphs separated by blank lines)
     *  - buttonurl, buttontext: action button
     *  - footer: footer HTML (from a language string)
     *  - request: data of the request (user, course, comment, reason, status...)
     */
    public function __construct(array $data) {
        $this->data = $data;
    }

    /**
     * Brand colour of the e-mails (setting emailcolor, with a neutral default).
     *
     * @return string
     */
    public static function get_color(): string {
        $color = (string) get_config('enrol_slxdapproval', 'emailcolor');
        return preg_match('/^#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?$/', $color) ? $color : self::DEFAULT_COLOR;
    }

    /**
     * Data for the templates.
     *
     * @param renderer_base $output
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        global $SITE;
        $body = trim(str_replace("\r\n", "\n", (string) ($this->data['body'] ?? '')));
        $paragraphs = [];
        foreach (preg_split('/\n\s*\n/', $body) as $paragraph) {
            if (trim($paragraph) !== '') {
                $paragraphs[] = ['text' => trim($paragraph)];
            }
        }
        $footer = (string) ($this->data['footer'] ?? '');
        return [
            'type' => $this->data['type'] ?? '',
            'lang' => current_language(),
            'color' => self::get_color(),
            'sitename' => format_string($SITE->fullname, true, ['context' => \context_system::instance(), 'escape' => false]),
            'heading' => $this->data['heading'] ?? '',
            'body' => $body,
            'paragraphs' => $paragraphs,
            'buttonurl' => $this->data['buttonurl'] ?? '',
            'buttontext' => $this->data['buttontext'] ?? '',
            'hasbutton' => !empty($this->data['buttonurl']),
            'footer' => $footer,
            'footertext' => trim(html_to_text($footer)),
            'request' => $this->data['request'] ?? [],
        ];
    }

    /**
     * HTML version.
     *
     * @param renderer_base $output
     * @return string
     */
    public function render_html(renderer_base $output): string {
        return $output->render_from_template('enrol_slxdapproval/email_html', $this->export_for_template($output));
    }

    /**
     * Plain text version.
     *
     * @param renderer_base $output
     * @return string
     */
    public function render_text(renderer_base $output): string {
        $text = $output->render_from_template('enrol_slxdapproval/email_text', $this->export_for_template($output));
        return trim(preg_replace("/\n{3,}/", "\n\n", str_replace("\r\n", "\n", $text)));
    }
}
