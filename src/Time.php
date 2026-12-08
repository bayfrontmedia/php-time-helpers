<?php

namespace Bayfront\TimeHelpers;

use DateTime;
use DateTimeZone;
use Exception;

class Time
{

    /*
     * Required keys for a language array
     */

    private const LANGUAGE_KEYS = [
        'year',
        'years',
        'month',
        'months',
        'week',
        'weeks',
        'day',
        'days',
        'hour',
        'hours',
        'minute',
        'minutes',
        'second',
        'seconds',
        'past',
        'present',
        'future'
    ];

    /*
     * Default language array
     */

    private const LANGUAGE = [
        'year' => 'year',
        'years' => 'years',
        'month' => 'month',
        'months' => 'months',
        'week' => 'week',
        'weeks' => 'weeks',
        'day' => 'day',
        'days' => 'days',
        'hour' => 'hour',
        'hours' => 'hours',
        'minute' => 'minute',
        'minutes' => 'minutes',
        'second' => 'second',
        'seconds' => 'seconds',
        'past' => 'ago',
        'present' => 'just now',
        'future' => 'to go'
    ];

    /*
     * Seconds in each unit of time used by humanArray (months and years are approximate)
     */

    private const UNITS = [
        'year' => 31536000, // 86400 * 365
        'month' => 2592000, // 86400 * 30
        'week' => 604800, // 86400 * 7
        'day' => 86400,
        'hour' => 3600,
        'minute' => 60,
        'second' => 1
    ];

    private const DAYS = [
        1 => 'Monday',
        2 => 'Tuesday',
        3 => 'Wednesday',
        4 => 'Thursday',
        5 => 'Friday',
        6 => 'Saturday',
        7 => 'Sunday'
    ];

    private const DAY_LAST = 'last';
    private const DAY_NEXT = 'next';

    /**
     * Valid timezone identifiers, as keys (cached on first use).
     *
     * @var array<string, int>|null
     */
    private static ?array $timezones = null;

    /**
     * Get timestamp of a date/time string, or null if it cannot be parsed.
     *
     * @param string $date (Any valid date/time format)
     * @return int|null
     */
    private static function toTimestamp(string $date): ?int
    {
        $timestamp = strtotime($date);
        return $timestamp === false ? null : $timestamp;
    }

    /**
     * Get estimated minutes necessary to read content, based on
     * reading a given amount of words per minute (WPM).
     *
     * @param string $content
     * @param int $wpm
     * @return int (Read time in minutes. Minimum of 1, or 0 if $wpm is 0)
     */
    public static function getReadTime(string $content, int $wpm = 180): int
    {

        if ($wpm === 0) {
            return 0;
        }

        return max(1, (int)round(str_word_count($content) / $wpm));

    }

    /**
     * Returns datetime of a given timestamp, or current time (default).
     *
     * @param int|null $timestamp
     * @return string
     */
    public static function getDateTime(?int $timestamp = null): string
    {
        return date('Y-m-d H:i:s', $timestamp ?? time());
    }

    /**
     * Checks if a given year is a leap year using current year by default.
     *
     * @param int|null $year (Four digit year, PHP date('Y') format)
     * @return bool
     */
    public static function isLeapYear(?int $year = null): bool
    {
        $year = $year ?? (int)date('Y');
        return $year % 4 == 0 && ($year % 100 != 0 || $year % 400 == 0);
    }

    /**
     * Returns human time as an array.
     *
     * Values are floats, except "tense", which is a string.
     *
     * @param int $time_start (Timestamp of starting time)
     * @param int $time_end (Timestamp of ending time)
     * @param string $limit (Limit of time duration to calculate: year, month, week, day, hour, minute or second. Any other value is treated as second)
     * @param array<string, string>|null $language (Custom language to return. If any key is missing, the default language is used)
     * @return array<string, float|string>
     */
    public static function humanArray(int $time_start, int $time_end, string $limit = 'year', ?array $language = null): array
    {

        if ($language === null || array_diff_key(array_flip(self::LANGUAGE_KEYS), $language) !== []) {
            $language = self::LANGUAGE;
        }

        $diff = $time_end - $time_start;

        if ($diff == 0) {
            return ['tense' => $language['present']];
        }

        $tense = $language['future'];

        if ($diff < 0) { // If in the past
            $tense = $language['past'];
            $diff = abs($diff);
        }

        $return = [];

        $found = false;

        foreach (self::UNITS as $unit => $seconds) {

            if ($unit != $limit && false === $found && $unit != 'second') { // Skip units above the given $limit
                continue;
            }

            $found = true;

            $total = floor($diff / $seconds);

            $return[$language[$total != 1 ? $unit . 's' : $unit]] = $total; // Plural or singular translation

            $diff -= $total * $seconds; // Calculate remaining seconds

        }

        $return['tense'] = $tense;

        return $return;

    }

    /**
     * Returns human time as a string.
     *
     * @param int $time_start (Timestamp of starting time)
     * @param int $time_end (Timestamp of ending time)
     * @param string $limit (Limit of time duration to calculate)
     * @param array<string, string>|null $language (Custom language to return)
     * @return string
     */
    public static function human(int $time_start, int $time_end, string $limit = 'year', ?array $language = null): string
    {

        $return = '';

        foreach (self::humanArray($time_start, $time_end, $limit, $language) as $k => $v) {

            if (is_numeric($v) && $v == 0) { // Skip zero values
                continue;
            } else if (!is_numeric($v)) {
                $return .= $v . ' ';
            } else {
                $return .= $v . ' ' . $k . ' ';
            }

        }

        return rtrim($return);

    }

    /**
     * Convert datetime to ISO-8601 format in UTC.
     *
     * Strings without a timezone are interpreted using the default timezone.
     *
     * @param int|string $datetime (Any valid date/time formatted string or timestamp)
     * @return string
     */
    public static function toIso8601(int|string $datetime): string
    {
        return self::toTimezone($datetime, 'UTC', 'Y-m-d\TH:i:sp');
    }

    /**
     * Convert datetime to format using timezone.
     *
     * Strings without a timezone are interpreted using the default timezone.
     * Numeric strings which are not a valid date/time format are treated as timestamps.
     * Strings which cannot be parsed are treated as timestamp 0.
     *
     * See: https://www.php.net/manual/en/timezones.php
     *
     * @param int|string $datetime (Any valid date/time formatted string or timestamp)
     * @param string $timezone (Any valid timezone identifier)
     * @param string $format (Any valid date/time format)
     * @return string
     * @throws Exception (If $timezone is invalid)
     */
    public static function toTimezone(int|string $datetime, string $timezone, string $format = 'U'): string
    {

        $dt = new DateTime();
        $dt->setTimezone(new DateTimeZone($timezone));

        if (is_string($datetime)) {

            $timestamp = self::toTimestamp($datetime);

            if ($timestamp === null && ctype_digit($datetime)) {
                $timestamp = (int)$datetime;
            }

            $datetime = $timestamp ?? 0;

        }

        $dt->setTimestamp($datetime);
        return $dt->format($format);

    }

    /**
     * Checks if string is a valid timezone identifier.
     *
     * See: https://www.php.net/manual/en/timezones.php
     *
     * @param string $timezone
     * @return bool
     */
    public static function isTimezone(string $timezone): bool
    {

        if (self::$timezones === null) {
            self::$timezones = array_flip(DateTimeZone::listIdentifiers());
        }

        return isset(self::$timezones[$timezone]);

    }

    /**
     * Checks if value is a given dateTime format.
     *
     * See: https://www.php.net/manual/en/function.date.php
     *
     * @param string $date
     * @param string $format (Any valid date/time format)
     * @param bool $strict (Return false if the date has warnings, such as an invalid day of the month)
     * @return bool
     */
    public static function isFormat(string $date, string $format, bool $strict = true): bool
    {

        if (DateTime::createFromFormat($format, $date) === false) {
            return false;
        }

        if ($strict) {

            $errors = DateTime::getLastErrors(); // false on PHP 8.2+ if no warnings or errors

            return !is_array($errors) || $errors['warning_count'] == 0;

        }

        return true;

    }

    /**
     * Checks if date/time is in the past.
     * Returns false if the date/time cannot be parsed.
     *
     * See: https://www.php.net/manual/en/datetime.formats.php
     *
     * @param string $date (Any valid date/time format)
     * @return bool
     */
    public static function inPast(string $date): bool
    {
        $timestamp = self::toTimestamp($date);
        return $timestamp !== null && $timestamp < time();
    }

    /**
     * Checks if date/time is in the future.
     * Returns false if the date/time cannot be parsed.
     *
     * See: https://www.php.net/manual/en/datetime.formats.php
     *
     * @param string $date (Any valid date/time format)
     * @return bool
     */
    public static function inFuture(string $date): bool
    {
        $timestamp = self::toTimestamp($date);
        return $timestamp !== null && $timestamp > time();
    }

    /**
     * Checks if date/time is before a given date/time.
     * Returns false if either date/time cannot be parsed.
     *
     * See: https://www.php.net/manual/en/datetime.formats.php
     *
     * @param string $date (Any valid date/time format)
     * @param string $before (Any valid date/time format)
     * @return bool
     */
    public static function isBefore(string $date, string $before): bool
    {
        $date = self::toTimestamp($date);
        $before = self::toTimestamp($before);
        return $date !== null && $before !== null && $date < $before;
    }

    /**
     * Checks if date/time is after a given date/time.
     * Returns false if either date/time cannot be parsed.
     *
     * See: https://www.php.net/manual/en/datetime.formats.php
     *
     * @param string $date (Any valid date/time format)
     * @param string $after (Any valid date/time format)
     * @return bool
     */
    public static function isAfter(string $date, string $after): bool
    {
        $date = self::toTimestamp($date);
        $after = self::toTimestamp($after);
        return $date !== null && $after !== null && $date > $after;
    }

    /**
     * Return the amount of time (in seconds) the callback took to execute.
     *
     * @param callable $callback
     * @param int $times (Number of times to iterate the callback)
     * @param int $decimals (Number of decimal places to round to)
     * @return float
     */
    public static function stopwatch(callable $callback, int $times = 1, int $decimals = 5): float
    {

        $start = hrtime(true); // Monotonic, unaffected by system clock changes

        for ($i = 0; $i < $times; $i++) {
            $callback();
        }

        return round((hrtime(true) - $start) / 1e9, $decimals);

    }

    /**
     * Is date a weekday?
     * Returns false if the date cannot be parsed.
     *
     * @param string $date (Any valid date/time format)
     * @return bool
     */
    public static function isWeekday(string $date): bool
    {
        $timestamp = self::toTimestamp($date);
        return $timestamp !== null && (int)date('N', $timestamp) <= 5;
    }

    /**
     * Is date a weekend?
     * Returns false if the date cannot be parsed.
     *
     * @param string $date (Any valid date/time format)
     * @return bool
     */
    public static function isWeekend(string $date): bool
    {
        $timestamp = self::toTimestamp($date);
        return $timestamp !== null && (int)date('N', $timestamp) >= 6;
    }

    /**
     * Get random date between two dates.
     *
     * Dates which cannot be parsed are treated as timestamp 0.
     * Not cryptographically secure.
     *
     * @param string $start_date (Any valid date/time format)
     * @param string|null $end_date (Any valid date/time format. If null, the current date will be used)
     * @param string $format (Date format to be returned)
     * @return string
     */
    public static function getRandomDate(string $start_date = '1900-01-01', ?string $end_date = null, string $format = 'Y-m-d H:i:s'): string
    {

        $start = self::toTimestamp($start_date) ?? 0;
        $end = $end_date === null ? time() : (self::toTimestamp($end_date) ?? 0);

        if ($start > $end) { // Swap if out of order
            [$start, $end] = [$end, $start];
        }

        return date($format, mt_rand($start, $end));

    }

    /**
     * Get date of the last/next occurring day from a given day and date.
     *
     * When the date is not returned as-is, the time is reset to 00:00:00.
     *
     * @param string $modifier (Any valid DAY_* constant)
     * @param int $day (Numeric day)
     * @param string $date (Any valid date/time format)
     * @param string $format (Date format to be returned)
     * @param bool $include_self (If true, the current date will be returned if it falls on the day provided)
     * @return string
     * @throws Exception (If $date is invalid)
     */
    private static function getDay(string $modifier, int $day, string $date, string $format = 'Y-m-d H:i:s', bool $include_self = true): string
    {

        $date = new DateTime($date);

        if ($include_self === false || (int)$date->format('N') !== $day) {
            $date->modify($modifier . ' ' . self::DAYS[$day]);
        }

        return $date->format($format);

    }

    /**
     * Get date of the previous occurring Monday from a given date.
     *
     * @param string $date (Any valid date/time format)
     * @param string $format (Date format to be returned)
     * @param bool $include_self (If true, the current date will be returned if it falls on a Monday)
     * @return string
     * @throws Exception
     */
    public static function lastMonday(string $date, string $format = 'Y-m-d H:i:s', bool $include_self = true): string
    {
        return self::getDay(self::DAY_LAST, 1, $date, $format, $include_self);
    }

    /**
     * Get date of the previous occurring Tuesday from a given date.
     *
     * @param string $date (Any valid date/time format)
     * @param string $format (Date format to be returned)
     * @param bool $include_self (If true, the current date will be returned if it falls on a Tuesday)
     * @return string
     * @throws Exception
     */
    public static function lastTuesday(string $date, string $format = 'Y-m-d H:i:s', bool $include_self = true): string
    {
        return self::getDay(self::DAY_LAST, 2, $date, $format, $include_self);
    }

    /**
     * Get date of the previous occurring Wednesday from a given date.
     *
     * @param string $date (Any valid date/time format)
     * @param string $format (Date format to be returned)
     * @param bool $include_self (If true, the current date will be returned if it falls on a Wednesday)
     * @return string
     * @throws Exception
     */
    public static function lastWednesday(string $date, string $format = 'Y-m-d H:i:s', bool $include_self = true): string
    {
        return self::getDay(self::DAY_LAST, 3, $date, $format, $include_self);
    }

    /**
     * Get date of the previous occurring Thursday from a given date.
     *
     * @param string $date (Any valid date/time format)
     * @param string $format (Date format to be returned)
     * @param bool $include_self (If true, the current date will be returned if it falls on a Thursday)
     * @return string
     * @throws Exception
     */
    public static function lastThursday(string $date, string $format = 'Y-m-d H:i:s', bool $include_self = true): string
    {
        return self::getDay(self::DAY_LAST, 4, $date, $format, $include_self);
    }

    /**
     * Get date of the previous occurring Friday from a given date.
     *
     * @param string $date (Any valid date/time format)
     * @param string $format (Date format to be returned)
     * @param bool $include_self (If true, the current date will be returned if it falls on a Friday)
     * @return string
     * @throws Exception
     */
    public static function lastFriday(string $date, string $format = 'Y-m-d H:i:s', bool $include_self = true): string
    {
        return self::getDay(self::DAY_LAST, 5, $date, $format, $include_self);
    }

    /**
     * Get date of the previous occurring Saturday from a given date.
     *
     * @param string $date (Any valid date/time format)
     * @param string $format (Date format to be returned)
     * @param bool $include_self (If true, the current date will be returned if it falls on a Saturday)
     * @return string
     * @throws Exception
     */
    public static function lastSaturday(string $date, string $format = 'Y-m-d H:i:s', bool $include_self = true): string
    {
        return self::getDay(self::DAY_LAST, 6, $date, $format, $include_self);
    }

    /**
     * Get date of the previous occurring Sunday from a given date.
     *
     * @param string $date (Any valid date/time format)
     * @param string $format (Date format to be returned)
     * @param bool $include_self (If true, the current date will be returned if it falls on a Sunday)
     * @return string
     * @throws Exception
     */
    public static function lastSunday(string $date, string $format = 'Y-m-d H:i:s', bool $include_self = true): string
    {
        return self::getDay(self::DAY_LAST, 7, $date, $format, $include_self);
    }

    /**
     * Get date of the next occurring Monday from a given date.
     *
     * @param string $date (Any valid date/time format)
     * @param string $format (Date format to be returned)
     * @param bool $include_self (If true, the current date will be returned if it falls on a Monday)
     * @return string
     * @throws Exception
     */
    public static function nextMonday(string $date, string $format = 'Y-m-d H:i:s', bool $include_self = true): string
    {
        return self::getDay(self::DAY_NEXT, 1, $date, $format, $include_self);
    }

    /**
     * Get date of the next occurring Tuesday from a given date.
     *
     * @param string $date (Any valid date/time format)
     * @param string $format (Date format to be returned)
     * @param bool $include_self (If true, the current date will be returned if it falls on a Tuesday)
     * @return string
     * @throws Exception
     */
    public static function nextTuesday(string $date, string $format = 'Y-m-d H:i:s', bool $include_self = true): string
    {
        return self::getDay(self::DAY_NEXT, 2, $date, $format, $include_self);
    }

    /**
     * Get date of the next occurring Wednesday from a given date.
     *
     * @param string $date (Any valid date/time format)
     * @param string $format (Date format to be returned)
     * @param bool $include_self (If true, the current date will be returned if it falls on a Wednesday)
     * @return string
     * @throws Exception
     */
    public static function nextWednesday(string $date, string $format = 'Y-m-d H:i:s', bool $include_self = true): string
    {
        return self::getDay(self::DAY_NEXT, 3, $date, $format, $include_self);
    }

    /**
     * Get date of the next occurring Thursday from a given date.
     *
     * @param string $date (Any valid date/time format)
     * @param string $format (Date format to be returned)
     * @param bool $include_self (If true, the current date will be returned if it falls on a Thursday)
     * @return string
     * @throws Exception
     */
    public static function nextThursday(string $date, string $format = 'Y-m-d H:i:s', bool $include_self = true): string
    {
        return self::getDay(self::DAY_NEXT, 4, $date, $format, $include_self);
    }

    /**
     * Get date of the next occurring Friday from a given date.
     *
     * @param string $date (Any valid date/time format)
     * @param string $format (Date format to be returned)
     * @param bool $include_self (If true, the current date will be returned if it falls on a Friday)
     * @return string
     * @throws Exception
     */
    public static function nextFriday(string $date, string $format = 'Y-m-d H:i:s', bool $include_self = true): string
    {
        return self::getDay(self::DAY_NEXT, 5, $date, $format, $include_self);
    }

    /**
     * Get date of the next occurring Saturday from a given date.
     *
     * @param string $date (Any valid date/time format)
     * @param string $format (Date format to be returned)
     * @param bool $include_self (If true, the current date will be returned if it falls on a Saturday)
     * @return string
     * @throws Exception
     */
    public static function nextSaturday(string $date, string $format = 'Y-m-d H:i:s', bool $include_self = true): string
    {
        return self::getDay(self::DAY_NEXT, 6, $date, $format, $include_self);
    }

    /**
     * Get date of the next occurring Sunday from a given date.
     *
     * @param string $date (Any valid date/time format)
     * @param string $format (Date format to be returned)
     * @param bool $include_self (If true, the current date will be returned if it falls on a Sunday)
     * @return string
     * @throws Exception
     */
    public static function nextSunday(string $date, string $format = 'Y-m-d H:i:s', bool $include_self = true): string
    {
        return self::getDay(self::DAY_NEXT, 7, $date, $format, $include_self);
    }

}
