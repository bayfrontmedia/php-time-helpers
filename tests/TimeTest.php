<?php

namespace Bayfront\TimeHelpers\Tests;

use Bayfront\TimeHelpers\Time;
use Exception;
use PHPUnit\Framework\TestCase;

class TimeTest extends TestCase
{

    private string $timezone;

    protected function setUp(): void
    {
        $this->timezone = date_default_timezone_get();
        date_default_timezone_set('UTC');
    }

    protected function tearDown(): void
    {
        date_default_timezone_set($this->timezone);
    }

    /*
     * getReadTime
     */

    public function testGetReadTime(): void
    {
        $this->assertSame(2, Time::getReadTime(str_repeat('word ', 300)));
        $this->assertSame(3, Time::getReadTime(str_repeat('word ', 300), 100));
    }

    public function testGetReadTimeMinimumIsOne(): void
    {
        $this->assertSame(1, Time::getReadTime(''));
        $this->assertSame(1, Time::getReadTime('A few words.'));
        $this->assertSame(1, Time::getReadTime('A few words.', -10));
    }

    public function testGetReadTimeZeroWpmReturnsZero(): void
    {
        $this->assertSame(0, Time::getReadTime('content', 0));
        $this->assertSame(0, Time::getReadTime('', 0));
    }

    /*
     * getDateTime
     */

    public function testGetDateTime(): void
    {
        $this->assertSame('2023-11-14 22:13:20', Time::getDateTime(1700000000));
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', Time::getDateTime());
    }

    /*
     * isLeapYear
     */

    public function testIsLeapYear(): void
    {
        $this->assertTrue(Time::isLeapYear(2024));
        $this->assertTrue(Time::isLeapYear(2000));
        $this->assertFalse(Time::isLeapYear(1900));
        $this->assertFalse(Time::isLeapYear(2023));
        $this->assertSame(Time::isLeapYear((int)date('Y')), Time::isLeapYear());
    }

    /*
     * humanArray / human
     */

    public function testHumanArray(): void
    {

        $this->assertSame([
            'day' => 1.0,
            'hour' => 1.0,
            'minute' => 1.0,
            'second' => 1.0,
            'tense' => 'to go'
        ], Time::humanArray(0, 90061, 'day'));

        $this->assertSame([
            'years' => 0.0,
            'months' => 0.0,
            'weeks' => 0.0,
            'days' => 2.0,
            'hours' => 0.0,
            'minutes' => 0.0,
            'seconds' => 0.0,
            'tense' => 'ago'
        ], Time::humanArray(172800, 0));

    }

    public function testHumanArrayPresent(): void
    {
        $this->assertSame(['tense' => 'just now'], Time::humanArray(100, 100));
    }

    public function testHumanArrayInvalidLimitUsesSeconds(): void
    {
        $this->assertSame(['seconds' => 90061.0, 'tense' => 'to go'], Time::humanArray(0, 90061, 'bogus'));
    }

    public function testHumanArrayCustomLanguage(): void
    {

        $language = [
            'year' => 'año',
            'years' => 'años',
            'month' => 'mes',
            'months' => 'meses',
            'week' => 'semana',
            'weeks' => 'semanas',
            'day' => 'día',
            'days' => 'días',
            'hour' => 'hora',
            'hours' => 'horas',
            'minute' => 'minuto',
            'minutes' => 'minutos',
            'second' => 'segundo',
            'seconds' => 'segundos',
            'past' => 'atrás',
            'present' => 'ahora',
            'future' => 'restante'
        ];

        $this->assertSame('2 minutos 1 segundo atrás', Time::human(121, 0, 'minute', $language));

    }

    public function testHumanArrayIncompleteLanguageUsesDefault(): void
    {
        $this->assertSame('2 minutes 1 second ago', Time::human(121, 0, 'minute', ['minute' => 'minuto']));
    }

    public function testHuman(): void
    {
        $this->assertSame('1 day 1 hour 1 minute 1 second to go', Time::human(0, 90061));
        $this->assertSame('14 hours 10 minutes 1 second to go', Time::human(0, 51001, 'hour'));
        $this->assertSame('just now', Time::human(5, 5));
    }

    /*
     * toIso8601 / toTimezone
     */

    public function testToIso8601(): void
    {
        $this->assertSame('2023-11-14T22:13:20Z', Time::toIso8601(1700000000));
        $this->assertSame('2025-01-01T00:00:00Z', Time::toIso8601('2025-01-01 00:00:00'));
        $this->assertSame('2025-01-01T05:00:00Z', Time::toIso8601('2025-01-01 00:00:00 America/New_York'));
    }

    public function testToTimezone(): void
    {
        $this->assertSame('2023-11-14 17:13:20', Time::toTimezone(1700000000, 'America/New_York', 'Y-m-d H:i:s'));
        $this->assertSame('1700000000', Time::toTimezone(1700000000, 'Asia/Tokyo'));
    }

    public function testToTimezoneNumericString(): void
    {
        $this->assertSame('2023-11-14T22:13:20Z', Time::toIso8601('1700000000'));
        $this->assertSame('2025-01-01T00:00:00Z', Time::toIso8601('20250101')); // Valid date/time format
    }

    public function testToTimezoneUnparseableStringIsZero(): void
    {
        $this->assertSame('1970-01-01T00:00:00Z', Time::toIso8601('garbage'));
    }

    public function testToTimezoneInvalidTimezoneThrows(): void
    {
        $this->expectException(Exception::class);
        Time::toTimezone(0, 'Not/AZone');
    }

    /*
     * isTimezone
     */

    public function testIsTimezone(): void
    {
        $this->assertTrue(Time::isTimezone('America/New_York'));
        $this->assertTrue(Time::isTimezone('UTC'));
        $this->assertFalse(Time::isTimezone('Not/AZone'));
        $this->assertFalse(Time::isTimezone(''));
    }

    /*
     * isFormat
     */

    public function testIsFormat(): void
    {
        $this->assertTrue(Time::isFormat('2020-07-18', 'Y-m-d'));
        $this->assertTrue(Time::isFormat('2020-02-29', 'Y-m-d'));
        $this->assertFalse(Time::isFormat('2020-07-18', 'Y-m-d H:i:s'));
        $this->assertFalse(Time::isFormat('not a date', 'Y-m-d'));
    }

    public function testIsFormatStrict(): void
    {
        $this->assertFalse(Time::isFormat('2021-02-30', 'Y-m-d'));
        $this->assertTrue(Time::isFormat('2021-02-30', 'Y-m-d', false));
    }

    /*
     * inPast / inFuture / isBefore / isAfter
     */

    public function testInPastAndInFuture(): void
    {
        $this->assertTrue(Time::inPast('2000-01-01'));
        $this->assertFalse(Time::inPast('2999-01-01'));
        $this->assertTrue(Time::inFuture('2999-01-01'));
        $this->assertFalse(Time::inFuture('2000-01-01'));
    }

    public function testInPastAndInFutureUnparseable(): void
    {
        $this->assertFalse(Time::inPast('garbage'));
        $this->assertFalse(Time::inFuture('garbage'));
    }

    public function testIsBeforeAndIsAfter(): void
    {
        $this->assertTrue(Time::isBefore('2020-01-01', '2020-01-02'));
        $this->assertFalse(Time::isBefore('2020-01-02', '2020-01-01'));
        $this->assertFalse(Time::isBefore('2020-01-01', '2020-01-01'));
        $this->assertTrue(Time::isAfter('2020-01-02', '2020-01-01'));
        $this->assertFalse(Time::isAfter('2020-01-01', '2020-01-02'));
        $this->assertFalse(Time::isAfter('2020-01-01', '2020-01-01'));
    }

    public function testIsBeforeAndIsAfterUnparseable(): void
    {
        $this->assertFalse(Time::isBefore('garbage', '2020-01-01'));
        $this->assertFalse(Time::isBefore('2020-01-01', 'garbage'));
        $this->assertFalse(Time::isAfter('garbage', '2020-01-01'));
        $this->assertFalse(Time::isAfter('2020-01-01', 'garbage'));
    }

    /*
     * stopwatch
     */

    public function testStopwatch(): void
    {

        $count = 0;

        $elapsed = Time::stopwatch(function () use (&$count): void {
            $count++;
            usleep(1000);
        }, 3);

        $this->assertSame(3, $count);
        $this->assertGreaterThanOrEqual(0.003, $elapsed);

    }

    public function testStopwatchDecimals(): void
    {
        $this->assertSame(0.0, Time::stopwatch(function (): void {
        }, 1, 0));
    }

    /*
     * isWeekday / isWeekend
     */

    public function testIsWeekdayAndIsWeekend(): void
    {

        foreach (['2025-11-03', '2025-11-04', '2025-11-05', '2025-11-06', '2025-11-07'] as $date) {
            $this->assertTrue(Time::isWeekday($date), $date);
            $this->assertFalse(Time::isWeekend($date), $date);
        }

        foreach (['2025-11-08', '2025-11-09'] as $date) {
            $this->assertFalse(Time::isWeekday($date), $date);
            $this->assertTrue(Time::isWeekend($date), $date);
        }

    }

    public function testIsWeekdayAndIsWeekendUnparseable(): void
    {
        $this->assertFalse(Time::isWeekday('garbage'));
        $this->assertFalse(Time::isWeekend('garbage'));
    }

    /*
     * getRandomDate
     */

    public function testGetRandomDate(): void
    {

        for ($i = 0; $i < 50; $i++) {

            $date = Time::getRandomDate('2020-01-01', '2020-12-31', 'Y-m-d');

            $this->assertGreaterThanOrEqual('2020-01-01', $date);
            $this->assertLessThanOrEqual('2020-12-31', $date);

        }

    }

    public function testGetRandomDateSwapsOutOfOrderDates(): void
    {
        $date = Time::getRandomDate('2020-01-02', '2020-01-01', 'Y-m-d');
        $this->assertContains($date, ['2020-01-01', '2020-01-02']);
    }

    public function testGetRandomDateDefaults(): void
    {
        $date = Time::getRandomDate();
        $this->assertTrue(Time::isFormat($date, 'Y-m-d H:i:s'));
        $this->assertFalse(Time::inFuture($date));
    }

    public function testGetRandomDateSameDate(): void
    {
        $this->assertSame('2020-06-15 12:00:00', Time::getRandomDate('2020-06-15 12:00:00', '2020-06-15 12:00:00'));
    }

    /*
     * last* / next*
     */

    public function testLastDays(): void
    {

        // 2025-11-05 is a Wednesday
        $date = '2025-11-05 14:30:00';

        $this->assertSame('2025-11-03 00:00:00', Time::lastMonday($date));
        $this->assertSame('2025-11-04 00:00:00', Time::lastTuesday($date));
        $this->assertSame('2025-11-05 14:30:00', Time::lastWednesday($date));
        $this->assertSame('2025-10-29 00:00:00', Time::lastWednesday($date, 'Y-m-d H:i:s', false));
        $this->assertSame('2025-10-30 00:00:00', Time::lastThursday($date));
        $this->assertSame('2025-10-31 00:00:00', Time::lastFriday($date));
        $this->assertSame('2025-11-01 00:00:00', Time::lastSaturday($date));
        $this->assertSame('2025-11-02', Time::lastSunday($date, 'Y-m-d'));

    }

    public function testNextDays(): void
    {

        // 2025-11-05 is a Wednesday
        $date = '2025-11-05 14:30:00';

        $this->assertSame('2025-11-10 00:00:00', Time::nextMonday($date));
        $this->assertSame('2025-11-11 00:00:00', Time::nextTuesday($date));
        $this->assertSame('2025-11-05 14:30:00', Time::nextWednesday($date));
        $this->assertSame('2025-11-12 00:00:00', Time::nextWednesday($date, 'Y-m-d H:i:s', false));
        $this->assertSame('2025-11-06 00:00:00', Time::nextThursday($date));
        $this->assertSame('2025-11-07 00:00:00', Time::nextFriday($date));
        $this->assertSame('2025-11-08 00:00:00', Time::nextSaturday($date));
        $this->assertSame('2025-11-09', Time::nextSunday($date, 'Y-m-d'));

    }

    public function testDayInvalidDateThrows(): void
    {
        $this->expectException(Exception::class);
        Time::lastMonday('garbage');
    }

}
