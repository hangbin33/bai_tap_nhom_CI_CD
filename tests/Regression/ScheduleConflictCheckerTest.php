<?php

namespace Tests\Unit;

use App\Services\ScheduleConflictChecker;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ScheduleConflictCheckerTest extends TestCase
{
    public static function scheduleCases(): array
    {
        $existing = [['weekday' => 2, 'start_time' => '08:00', 'end_time' => '10:00']];

        return [
            'different weekday' => [$existing, ['weekday' => 3, 'start_time' => '13:00', 'end_time' => '15:00'], false],
            'same day with a clear gap' => [$existing, ['weekday' => 2, 'start_time' => '13:00', 'end_time' => '15:00'], false],
            'clear overlap' => [$existing, ['weekday' => 2, 'start_time' => '09:00', 'end_time' => '11:00'], true],
        ];
    }

    #[DataProvider('scheduleCases')]
    public function test_it_detects_schedule_conflicts(array $existing, array $candidate, bool $expected): void
    {
        $this->assertSame($expected, (new ScheduleConflictChecker)->hasConflict($existing, $candidate));
    }

    // ===== TV2 - Bich Kha: test case bo sung =====

    private static function slot(int $day, string $start, string $end): array
    {
        return ['weekday' => $day, 'start_time' => $start, 'end_time' => $end];
    }

    public static function tv2ScheduleCases(): array
    {
        $base = [self::slot(2, '08:00', '10:00')];

        return [
            'TC11 danh sach rong'        => [[], self::slot(2, '08:00', '10:00'), false],
            'TC12 khac ngay'             => [$base, self::slot(3, '08:00', '10:00'), false],
            'TC13 tiep giap phia sau'    => [$base, self::slot(2, '10:00', '12:00'), false],
            'TC14 tiep giap phia truoc'  => [$base, self::slot(2, '06:00', '08:00'), false],
            'TC15 giao phan cuoi'        => [$base, self::slot(2, '09:00', '11:00'), true],
            'TC16 giao phan dau'         => [$base, self::slot(2, '07:00', '09:00'), true],
            'TC17 lop moi nam trong'     => [$base, self::slot(2, '08:30', '09:30'), true],
            'TC18 lop moi bao ngoai'     => [$base, self::slot(2, '07:00', '11:00'), true],
            'TC19 trung hoan toan'       => [$base, self::slot(2, '08:00', '10:00'), true],
            'TC20 trung voi lop thu hai' => [
                [self::slot(3, '08:00', '10:00'), self::slot(2, '13:00', '15:00')],
                self::slot(2, '14:00', '16:00'),
                true,
            ],
            'TC21 dinh dang co giay'     => [$base, self::slot(2, '09:00:00', '11:00:00'), true],
        ];
    }

    #[DataProvider('tv2ScheduleCases')]
    public function test_trung_lich(array $registered, array $candidate, bool $expected): void
    {
        $this->assertSame($expected, (new ScheduleConflictChecker)->hasConflict($registered, $candidate));
    }

    public static function invalidTimeCases(): array
    {
        return [
            'TC22 sai dinh dang'        => ['8h00', '10:00'],
            'TC23 gio khong ton tai'    => ['25:00', '26:00'],
            'TC24 ket thuc truoc'       => ['10:00', '08:00'],
            'TC25 ket thuc bang dau'    => ['08:00', '08:00'],
        ];
    }

    #[DataProvider('invalidTimeCases')]
    public function test_thoi_gian_khong_hop_le(string $start, string $end): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new ScheduleConflictChecker)->hasConflict(
            [self::slot(2, '08:00', '10:00')],
            self::slot(2, $start, $end)
        );
    }
}
