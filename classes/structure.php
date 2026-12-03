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

namespace calendartype_ethiopian;

use core_calendar\type_base;

/**
 * The Ethiopian calendar: twelve months of 30 days, then Pagume of 5 days (6 the year before a Gregorian leap year).
 *
 * Years count from the Amete Mihret era, the civil calendar of Ethiopia. Conversion goes through the Julian day number.
 *
 * @package    calendartype_ethiopian
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class structure extends type_base {
    /** @var int Julian day number of 1 Meskerem 1 (Amete Mihret). */
    public const EPOCH = 1724221;

    /** @var int Julian day number of 1 January 1970. */
    public const UNIX_EPOCH = 2440588;

    /**
     * Returns the name of the calendar.
     *
     * @return string
     */
    public function get_name() {
        return 'ethiopian';
    }

    /**
     * Returns every day a month can have, for the date selectors.
     *
     * @return array
     */
    public function get_days() {
        $days = range(1, 30);
        return array_combine($days, $days);
    }

    /**
     * Returns the thirteen month names.
     *
     * @return array
     */
    public function get_months() {
        $months = [];
        for ($i = 1; $i <= 13; $i++) {
            $months[$i] = get_string('month' . $i, 'calendartype_ethiopian');
        }
        return $months;
    }

    /**
     * Returns the minimum year for the calendar (Gregorian 1900).
     *
     * @return int
     */
    public function get_min_year() {
        return 1892;
    }

    /**
     * Returns the maximum year for the calendar (Gregorian 2050).
     *
     * @return int
     */
    public function get_max_year() {
        return 2043;
    }

    /**
     * Returns an array of years.
     *
     * @param int|null $minyear
     * @param int|null $maxyear
     * @return array
     */
    public function get_years($minyear = null, $maxyear = null) {
        $years = range($minyear ?? $this->get_min_year(), $maxyear ?? $this->get_max_year());
        return array_combine($years, $years);
    }

    /**
     * Returns the days, months and years for a date selector, in display order.
     *
     * @param int|null $minyear
     * @param int|null $maxyear
     * @return array
     */
    public function get_date_order($minyear = null, $maxyear = null) {
        return [
            'day' => $this->get_days(),
            'month' => $this->get_months(),
            'year' => $this->get_years($minyear, $maxyear),
        ];
    }

    /**
     * Returns the number of days in a week.
     *
     * @return int
     */
    public function get_num_weekdays() {
        return 7;
    }

    /**
     * Returns the weekday names, Sunday first, from core's calendar strings.
     *
     * @return array
     */
    public function get_weekdays() {
        $weekdays = [];
        foreach (
            ['sun' => 'sunday', 'mon' => 'monday', 'tue' => 'tuesday', 'wed' => 'wednesday',
                'thu' => 'thursday', 'fri' => 'friday', 'sat' => 'saturday'] as $short => $full
        ) {
            $weekdays[] = [
                'shortname' => get_string($short, 'calendar'),
                'fullname' => get_string($full, 'calendar'),
            ];
        }
        return $weekdays;
    }

    /**
     * Returns the first day of the week, from the site, the language or the user's preference.
     *
     * @return int
     */
    public function get_starting_weekday() {
        global $CFG;

        $firstday = $CFG->calendar_startwday ?? get_string('firstdayofweek', 'langconfig');
        $startingweekday = is_numeric($firstday) ? intval($firstday) % 7 : CALENDAR_DEFAULT_STARTING_WEEKDAY;
        return get_user_preferences('calendar_startwday', $startingweekday);
    }

    /**
     * Returns the day of the week (0 is Sunday) for an Ethiopian date.
     *
     * @param int $year
     * @param int $month
     * @param int $day
     * @return int
     */
    public function get_weekday($year, $month, $day) {
        // The Julian day number plus one, modulo seven, counts from Sunday.
        return (self::to_jdn((int) $year, (int) $month, (int) $day) + 1) % 7;
    }

    /**
     * Returns the number of days in a month.
     *
     * @param int $year
     * @param int $month
     * @return int
     */
    public function get_num_days_in_month($year, $month) {
        if ($month < 13) {
            return 30;
        }
        return self::is_leap_year((int) $year) ? 6 : 5;
    }

    /**
     * Returns the month before, as [month, year].
     *
     * @param int $year
     * @param int $month
     * @return array
     */
    public function get_prev_month($year, $month) {
        return $month == 1 ? [13, $year - 1] : [$month - 1, $year];
    }

    /**
     * Returns the month after, as [month, year].
     *
     * @param int $year
     * @param int $month
     * @return array
     */
    public function get_next_month($year, $month) {
        return $month == 13 ? [1, $year + 1] : [$month + 1, $year];
    }

    /**
     * Formats a timestamp with strftime tokens, the date parts in the Ethiopian calendar.
     *
     * Day, month and year tokens (%d %e %j %m %b %h %B %y %Y %C and the compounds %D %F %x) are filled in here.
     * Everything else (weekday names, time of day) goes to core, which does not depend on the calendar.
     *
     * @param int $time the timestamp in UTC
     * @param string $format strftime format
     * @param int|float|string $timezone the user's time zone, 99 for the user's own
     * @param bool $fixday drop the leading zero from %d
     * @param bool $fixhour drop the leading zero from %I
     * @return string
     */
    public function timestamp_to_date_string($time, $format, $timezone, $fixday, $fixhour) {
        global $CFG;

        if (empty($format)) {
            $format = get_string('strftimedaydatetime', 'langconfig');
        }
        if (!is_numeric($time)) {
            $time = 0;
        }

        $tz = \core_date::get_user_timezone_object($timezone);
        $local = (new \DateTime('@' . (int) $time))->setTimezone($tz);
        $date = $this->convert_from_gregorian(
            (int) $local->format('Y'),
            (int) $local->format('n'),
            (int) $local->format('j')
        );
        $yday = 30 * ($date['month'] - 1) + $date['day'];

        $values = [
            'd' => (empty($CFG->nofixday) && $fixday) ? (string) $date['day'] : sprintf('%02d', $date['day']),
            'e' => (string) $date['day'],
            'j' => sprintf('%03d', $yday),
            'm' => sprintf('%02d', $date['month']),
            'b' => get_string('monthshort' . $date['month'], 'calendartype_ethiopian'),
            'B' => get_string('month' . $date['month'], 'calendartype_ethiopian'),
            'y' => sprintf('%02d', $date['year'] % 100),
            'Y' => (string) $date['year'],
            'C' => sprintf('%02d', intdiv($date['year'], 100)),
        ];
        $values['h'] = $values['b'];
        $compounds = ['D' => '%m/%d/%y', 'F' => '%Y-%m-%d', 'x' => '%d/%m/%Y'];

        $format = preg_replace_callback('/%(.)/su', function ($m) use ($compounds) {
            return $compounds[$m[1]] ?? $m[0];
        }, $format);
        $format = preg_replace_callback('/%(.)/su', function ($m) use ($values, $fixhour, $CFG) {
            if (isset($values[$m[1]])) {
                return str_replace('%', '%%', $values[$m[1]]);
            }
            if ($m[1] === 'I' && empty($CFG->nofixhour) && $fixhour) {
                return 'DDHH%lHHDD';
            }
            return $m[0];
        }, $format);

        // Core formats in PHP's default time zone, so switch to the user's for the call, as the Gregorian type does.
        date_default_timezone_set($tz->getName());
        $text = \core_date::strftime($format, (int) $time, get_string('locale', 'langconfig'));
        \core_date::set_default_server_timezone();
        return preg_replace('/DDHH ?(\d{1,2})HHDD/', '$1', $text);
    }

    /**
     * Returns the date parts of a timestamp, as usergetdate() does, with an Ethiopian day, month and year.
     *
     * @param int $time the timestamp in UTC
     * @param int|float|string $timezone the user's time zone, 99 for the user's own
     * @return array
     */
    public function timestamp_to_date_array($time, $timezone = 99) {
        $parts = usergetdate($time, $timezone);
        $date = $this->convert_from_gregorian((int) $parts['year'], (int) $parts['mon'], (int) $parts['mday']);
        $parts['year'] = $date['year'];
        $parts['mon'] = $date['month'];
        $parts['mday'] = $date['day'];
        $parts['month'] = get_string('month' . $date['month'], 'calendartype_ethiopian');
        $parts['yday'] = 30 * ($date['month'] - 1) + $date['day'] - 1;
        return $parts;
    }

    /**
     * Converts an Ethiopian date to a Gregorian one.
     *
     * @param int $year
     * @param int $month
     * @param int $day
     * @param int $hour
     * @param int $minute
     * @return array year, month, day, hour, minute
     */
    public function convert_to_gregorian($year, $month, $day, $hour = 0, $minute = 0) {
        $unixday = self::to_jdn((int) $year, (int) $month, (int) $day) - self::UNIX_EPOCH;
        $date = new \DateTime('@' . ($unixday * DAYSECS));
        return [
            'year' => (int) $date->format('Y'),
            'month' => (int) $date->format('n'),
            'day' => (int) $date->format('j'),
            'hour' => $hour,
            'minute' => $minute,
        ];
    }

    /**
     * Converts a Gregorian date to an Ethiopian one.
     *
     * @param int $year
     * @param int $month
     * @param int $day
     * @param int $hour
     * @param int $minute
     * @return array year, month, day, hour, minute
     */
    public function convert_from_gregorian($year, $month, $day, $hour = 0, $minute = 0) {
        $date = new \DateTime('now', new \DateTimeZone('UTC'));
        $date->setDate((int) $year, (int) $month, (int) $day)->setTime(0, 0);
        // Midnight UTC is a whole number of days from 1970, before or after it.
        $jdn = intdiv($date->getTimestamp(), DAYSECS) + self::UNIX_EPOCH;

        $offset = $jdn - self::EPOCH;
        $ethyear = intdiv(4 * $offset + 1463, 1461);
        $dayofyear = $jdn - self::to_jdn($ethyear, 1, 1);
        return [
            'year' => $ethyear,
            'month' => intdiv($dayofyear, 30) + 1,
            'day' => $dayofyear % 30 + 1,
            'hour' => $hour,
            'minute' => $minute,
        ];
    }

    /**
     * Returns the charset for Windows locales. Not used by Moodle any more.
     *
     * @return string
     */
    public function locale_win_charset() {
        return get_string('localewincharset', 'langconfig');
    }

    /**
     * Whether Pagume has 6 days this year: the year whose number leaves 3 when divided by 4.
     *
     * @param int $year
     * @return bool
     */
    public static function is_leap_year(int $year): bool {
        return $year % 4 === 3;
    }

    /**
     * Returns the Julian day number of an Ethiopian date.
     *
     * @param int $year
     * @param int $month
     * @param int $day
     * @return int
     */
    private static function to_jdn(int $year, int $month, int $day): int {
        return self::EPOCH + 365 * ($year - 1) + intdiv($year, 4) + 30 * ($month - 1) + $day - 1;
    }
}
