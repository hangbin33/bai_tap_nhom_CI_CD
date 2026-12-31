<?php

namespace Tests\Regression;

use App\Services\InstallmentCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// Kiểm thử đơn vị: chia học phí thành các đợt (SRS Bài 1, mục 7)
class InstallmentCalculatorTest extends TestCase
{
    // Dữ liệu hợp lệ: [tổng tiền, số đợt, kết quả mong đợi]
    public static function duLieuHopLe(): array
    {
        return [
            'TC01 trả một đợt' => [4_500_000, 1, [4_500_000]],
            'TC02 chia hết' => [1_200_000, 3, [400_000, 400_000, 400_000]],
            'TC03 chia dư 1 đồng' => [1_000_000, 3, [333_334, 333_333, 333_333]],
            'TC04 chia dư 2 đồng' => [1_000_001, 3, [333_334, 333_334, 333_333]],
            'TC05 chia hai đợt' => [450_001, 2, [225_001, 225_000]],
            'TC06 chia mười một đợt' => [4_500_000, 11, [...array_fill(0, 10, 409_091), 409_090]],
            'TC07 chia mười hai đợt' => [100, 12, [9, 9, 9, 9, 8, 8, 8, 8, 8, 8, 8, 8]],
            'TC08 số tiền ít hơn số đợt' => [11, 12, [...array_fill(0, 11, 1), 0]],
            'TC09 tổng bằng 0, một đợt' => [0, 1, [0]],
            'TC10 tổng bằng 0, mười hai đợt' => [0, 12, array_fill(0, 12, 0)],
            'TC11 tổng 1 đồng, hai đợt' => [1, 2, [1, 0]],
        ];
    }

    #[DataProvider('duLieuHopLe')]
    public function test_chia_dung_tong_hoc_phi(int $tongTien, int $soDot, array $mongDoi): void
    {
        $ketQua = (new InstallmentCalculator)->split($tongTien, $soDot);

        $this->assertSame($mongDoi, $ketQua);
        $this->assertSame($tongTien, array_sum($ketQua));
    }

    // Dữ liệu không hợp lệ: [tổng tiền, số đợt]
    public static function duLieuKhongHopLe(): array
    {
        return [
            'TC12 tổng tiền âm' => [-1, 3],
            'TC13 số đợt bằng 0' => [4_500_000, 0],
            'TC14 số đợt bằng 13' => [4_500_000, 13],
            'TC15 số đợt âm' => [4_500_000, -1],
        ];
    }

    #[DataProvider('duLieuKhongHopLe')]
    public function test_tu_choi_du_lieu_khong_hop_le(int $tongTien, int $soDot): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new InstallmentCalculator)->split($tongTien, $soDot);
    }
}
