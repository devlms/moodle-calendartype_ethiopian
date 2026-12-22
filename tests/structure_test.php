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

#[\PHPUnit\Framework\Attributes\CoversClass(\calendartype_ethiopian\structure::class)]
/**
 * Tests for the Ethiopian calendar type.
 *
 * @package    calendartype_ethiopian
 * @category   test
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \calendartype_ethiopian\structure
 */
final class structure_test extends \advanced_testcase {
    /**
     * Known dates, checked against timeanddate.com and ICU's ethiopic calendar.
     *
     * @return array [gregorian y, m, d, ethiopian y, m, d]
     */
    public static function known_dates_provider(): array {
        return [
            'new year 2018' => [2025, 9, 11, 2018, 1, 1],
            'new year after a leap Pagume' => [2023, 9, 12, 2016, 1, 1],
            'sixth Pagume of leap year 2015' => [2023, 9, 11, 2015, 13, 6],
            'last day of a common year' => [2025, 9, 10, 2017, 13, 5],
            'Gregorian millennium' => [2000, 1, 1, 1992, 4, 22],
            'Ethiopian Christmas' => [2026, 1, 7, 2018, 4, 29],
            'a day in Hidar' => [2026, 12, 3, 2019, 3, 24],
            'Gregorian leap day' => [2024, 2, 29, 2016, 6, 21],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('known_dates_provider')]
    /**
     * Gregorian dates turn into the right Ethiopian dates.
     *
     * @param int $gy
     * @param int $gm
     * @param int $gd
     * @param int $ey
     * @param int $em
     * @param int $ed
     * @dataProvider known_dates_provider
     */
    public function test_convert_from_gregorian(int $gy, int $gm, int $gd, int $ey, int $em, int $ed): void {
        $date = (new structure())->convert_from_gregorian($gy, $gm, $gd, 14, 35);
        $this->assertSame(['year' => $ey, 'month' => $em, 'day' => $ed, 'hour' => 14, 'minute' => 35], $date);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('known_dates_provider')]
    /**
     * Ethiopian dates turn back into the right Gregorian dates.
     *
     * @param int $gy
     * @param int $gm
     * @param int $gd
     * @param int $ey
     * @param int $em
     * @param int $ed
     * @dataProvider known_dates_provider
     */
    public function test_convert_to_gregorian(int $gy, int $gm, int $gd, int $ey, int $em, int $ed): void {
        $date = (new structure())->convert_to_gregorian($ey, $em, $ed, 9, 5);
        $this->assertSame(['year' => $gy, 'month' => $gm, 'day' => $gd, 'hour' => 9, 'minute' => 5], $date);
    }

    /**
     * Every day from 1900 to 2060 matches ICU's ethiopic calendar, both ways.
     */
    public function test_matches_icu_for_every_day(): void {
        $formatter = new \IntlDateFormatter(
            'en@calendar=ethiopic',
            \IntlDateFormatter::NONE,
            \IntlDateFormatter::NONE,
            'UTC',
            \IntlDateFormatter::TRADITIONAL,
            'y-M-d'
        );
        $structure = new structure();
        $day = new \DateTimeImmutable('1900-03-01 12:00', new \DateTimeZone('UTC'));
        $end = new \DateTimeImmutable('2060-12-31 12:00', new \DateTimeZone('UTC'));
        $checked = 0;
        while ($day <= $end) {
            [$gy, $gm, $gd] = array_map('intval', explode('-', $day->format('Y-n-j')));
            [$ey, $em, $ed] = array_map('intval', explode('-', $formatter->format($day)));
            $from = $structure->convert_from_gregorian($gy, $gm, $gd);
            $this->assertSame([$ey, $em, $ed], [$from['year'], $from['month'], $from['day']], $day->format('Y-m-d'));
            $to = $structure->convert_to_gregorian($ey, $em, $ed);
            $this->assertSame([$gy, $gm, $gd], [$to['year'], $to['month'], $to['day']], "$ey-$em-$ed");
            $day = $day->modify('+1 day');
            $checked++;
        }
        $this->assertGreaterThan(58000, $checked);
    }

    /**
     * Twelve months of 30 days, then Pagume with 5 days, or 6 the year before a Gregorian leap year.
     */
    public function test_num_days_in_month(): void {
        $structure = new structure();
        for ($month = 1; $month <= 12; $month++) {
            $this->assertSame(30, $structure->get_num_days_in_month(2018, $month));
        }
        $this->assertSame(5, $structure->get_num_days_in_month(2018, 13));
        $this->assertSame(6, $structure->get_num_days_in_month(2019, 13));
        $this->assertSame(6, $structure->get_num_days_in_month(2015, 13));
        $this->assertSame(5, $structure->get_num_days_in_month(2016, 13));
    }

    /**
     * Months wrap after Pagume, not after the twelfth month.
     */
    public function test_prev_and_next_month(): void {
        $structure = new structure();
        $this->assertSame([13, 2018], $structure->get_next_month(2018, 12));
        $this->assertSame([1, 2019], $structure->get_next_month(2018, 13));
        $this->assertSame([4, 2018], $structure->get_next_month(2018, 3));
        $this->assertSame([13, 2017], $structure->get_prev_month(2018, 1));
        $this->assertSame([12, 2018], $structure->get_prev_month(2018, 13));
    }

    /**
     * Weekdays follow the real day: 1 Meskerem 2018 was a Thursday.
     */
    public function test_weekday(): void {
        $structure = new structure();
        $this->assertSame(4, $structure->get_weekday(2018, 1, 1));
        $this->assertSame(2, $structure->get_weekday(2018, 4, 28));
        $this->assertSame(7, $structure->get_num_weekdays());
    }

    /**
     * Thirteen month names, and the date selector offers 30 days and 13 months.
     */
    public function test_months_and_date_order(): void {
        $structure = new structure();
        $months = $structure->get_months();
        $this->assertCount(13, $months);
        $this->assertSame('Meskerem', $months[1]);
        $this->assertSame('Hidar', $months[3]);
        $this->assertSame('Pagume', $months[13]);

        $order = $structure->get_date_order(2015, 2020);
        $this->assertSame(['day', 'month', 'year'], array_keys($order));
        $this->assertCount(30, $order['day']);
        $this->assertCount(13, $order['month']);
        $this->assertSame(
            [2015 => 2015, 2016 => 2016, 2017 => 2017, 2018 => 2018, 2019 => 2019, 2020 => 2020],
            $order['year']
        );
        $this->assertSame('ethiopian', $structure->get_name());
        $this->assertLessThan($structure->get_max_year(), $structure->get_min_year());
    }

    /**
     * Formatting a timestamp, with day, month and year tokens in Ethiopian and the rest left to core.
     *
     * @return array
     */
    public static function date_string_provider(): array {
        // 2026-12-03 10:00 UTC is 24 Hidar 2019.
        $hidar = 1796292000;
        // 2025-09-10 22:30 UTC is 01:30 on 1 Meskerem 2018 in Addis Ababa, still 13 Pagume 2017 in UTC.
        $newyear = 1757543400;
        return [
            'full date and time' => [$hidar, '%A, %d %B %Y, %I:%M %p', 'UTC', true, true, 'Thursday, 24 Hidar 2019, 10:00 AM'],
            'short month and numbers' => [$hidar, '%d %b %y / %m', 'UTC', false, false, '24 Hid 19 / 03'],
            'compound tokens' => [$hidar, '%D | %F | %x', 'UTC', false, false, '03/24/19 | 2019-03-24 | 24/03/2019'],
            'day of year' => [$hidar, '%j', 'UTC', false, false, '084'],
            'user time zone moves the day' => [$newyear, '%e %B %Y %H:%M', 'Africa/Addis_Ababa', true, false,
                '1 Meskerem 2018 01:30'],
            'same instant in UTC' => [$newyear, '%d %B %Y', 'UTC', true, false, '5 Pagume 2017'],
            'leading zero kept without fixday' => [$newyear, '%d %B', 'Africa/Addis_Ababa', false, false, '01 Meskerem'],
            'literal percent' => [$hidar, '100%% %B', 'UTC', false, false, '100% Hidar'],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('date_string_provider')]
    /**
     * Timestamps format as Ethiopian dates.
     *
     * @param int $time
     * @param string $format
     * @param string $timezone
     * @param bool $fixday
     * @param bool $fixhour
     * @param string $expected
     * @dataProvider date_string_provider
     */
    public function test_timestamp_to_date_string(
        int $time,
        string $format,
        string $timezone,
        bool $fixday,
        bool $fixhour,
        string $expected
    ): void {
        $this->resetAfterTest();
        $structure = new structure();
        $this->assertSame($expected, $structure->timestamp_to_date_string($time, $format, $timezone, $fixday, $fixhour));
    }

    /**
     * An empty format falls back to the language's day, date and time format.
     */
    public function test_timestamp_to_date_string_default_format(): void {
        $this->resetAfterTest();
        $text = (new structure())->timestamp_to_date_string(1796292000, '', 'UTC', true, true);
        $this->assertStringContainsString('24 Hidar 2019', $text);
        $this->assertStringContainsString('Thursday', $text);
    }

    /**
     * The date array carries Ethiopian day, month and year, with the time of day untouched.
     */
    public function test_timestamp_to_date_array(): void {
        $this->resetAfterTest();
        $date = (new structure())->timestamp_to_date_array(1757543400, 'Africa/Addis_Ababa');
        $this->assertSame(2018, $date['year']);
        $this->assertSame(1, $date['mon']);
        $this->assertSame(1, $date['mday']);
        $this->assertSame('Meskerem', $date['month']);
        $this->assertSame(0, $date['yday']);
        $this->assertSame(1, (int) $date['hours']);
        $this->assertSame(30, (int) $date['minutes']);
        $this->assertSame(4, (int) $date['wday']);
        $this->assertSame(1757543400, $date[0]);
    }

    /**
     * Moodle's own helpers use the type: a site set to Ethiopian shows Ethiopian dates in userdate().
     */
    public function test_site_wide_userdate(): void {
        $this->resetAfterTest();
        set_config('calendartype', 'ethiopian');
        $this->setUser($this->getDataGenerator()->create_user(['timezone' => 'Africa/Addis_Ababa']));
        $this->assertSame('24 Hidar 2019', userdate(1796292000, '%d %B %Y'));
        $type = \core_calendar\type_factory::get_calendar_instance();
        $this->assertInstanceOf(structure::class, $type);
    }
}
