# Ethiopian calendar (calendartype_ethiopian)

Moodle in the calendar Ethiopia uses. Dates, due dates, the calendar and every date field read and take Ethiopian dates: 24 Hidar 2019 instead of 3 December 2026.

Moodle has calendar types for Hijri, Persian, Thai and Hebrew dates, but none for Ethiopia's civil calendar. This adds it.

## What changes

- Dates across Moodle: "Thursday, 24 Hidar 2019, 10:00 AM" on assignments, quizzes, forum posts and reports.
- The calendar's month view has 13 months. Pagume, the short last month, has 5 days, or 6 in the year before a Gregorian leap year (2019 and 2023, for example).
- Date fields (course start, due dates, quiz open and close) list Ethiopian days, months and years. What you pick is saved as the right moment, so everything still lines up with Gregorian users.
- Month names in English (Meskerem to Pagume) and in Amharic (መስከረም to ጳጉሜን) when Moodle is in Amharic.
- Time of day is unchanged: hours follow the clock set on the site, as with every calendar type.
- The small calendar button next to date fields only appears for Gregorian dates (a core limit for every other calendar type); the day, month and year menus work as usual.

## Use it

Install it, then pick who sees it:

- The whole site: Site administration > Appearance > Calendar > Calendar type.
- One person: Preferences > Calendar preferences > Preferred calendar (the menu shows once more than one type is installed).
- One course, for everyone in it: Course settings > Appearance > Force calendar.

## How it was checked

The conversion is plain arithmetic (Amete Mihret era, through the Julian day number). The tests compare it with ICU's Ethiopic calendar for every day from 1900 to 2060, in both directions. Behat checks the month view, moving into Pagume, a course date saved and read back, and that a Gregorian user outside the course still sees Gregorian dates.

Nothing is stored about anyone. Moodle 4.5 to 5.3. Built by DevLMS: https://devlms.com
