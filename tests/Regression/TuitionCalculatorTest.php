<?php

namespace Tests\Unit;

use App\Services\TuitionCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TuitionCalculatorTest extends TestCase
{
    public static function tuitionCases(): array
    {
        return [
            'ordinary tuition' => [4, 0, 1_800_000],
            'ordinary tuition with credit balance' => [4, 100_000, 1_700_000],
            'TC01 khong co so du' => [15, 0, 6_750_000],
            'TC02 co so du' => [15, 1_000_000, 5_750_000],
            'TC03 so du le' => [15, 1_234_567, 5_515_433],
            'TC04 mot tin chi' => [1, 0, 450_000],
            'TC05 so du nho hon hoc phi 1 dong' => [10, 4_499_999, 1],
            'TC06 so du bang hoc phi' => [10, 4_500_000, 0],
            'TC07 so du lon hon hoc phi 1 dong' => [10, 4_500_001, 0],
            'TC08 so du lon hon nhieu' => [10, 9_000_000, 0],
            'TC09 khong tin chi' => [0, 0, 0],
            'TC10 tin chi am' => [-1, 0, 0],
            'TC11 so du am' => [15, -1, 6_750_000],
            'TC12 ca hai deu am' => [-5, -500_000, 0],
        ];
    }

    #[DataProvider('tuitionCases')]
    public function test_it_matches_sample_cases(int $credits, int $creditBalance, int $expected): void
    {
        $result = (new TuitionCalculator)->calculate($credits, $creditBalance);
        $this->assertSame($expected, $result['total']);
    }

    public function test_tc13_khong_truyen_so_du_thi_mac_dinh_bang_0(): void
    {
        $result = (new TuitionCalculator)->calculate(3);

        $this->assertSame(1_350_000, $result['base']);
        $this->assertSame(0, $result['creditBalance']);
        $this->assertSame(1_350_000, $result['total']);
    }

    public function test_tc14_tra_ve_dung_base_va_so_du(): void
    {
        $result = (new TuitionCalculator)->calculate(15, 1_000_000);

        $this->assertSame(6_750_000, $result['base']);
        $this->assertSame(1_000_000, $result['creditBalance']);
    }

    public function test_tc15_gia_tri_am_duoc_tinh_la_0(): void
    {
        $result = (new TuitionCalculator)->calculate(-5, -500_000);

        $this->assertSame(0, $result['base']);
        $this->assertSame(0, $result['creditBalance']);
    }
}
