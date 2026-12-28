<?php

declare(strict_types=1);

namespace Tests\Regression;

use App\Services\InstallmentCalculator;
use App\Services\InvoiceQuotationService;
use App\Services\TuitionCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class InvoiceQuotationServiceTest extends TestCase
{
    private InvoiceQuotationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new InvoiceQuotationService(
            new TuitionCalculator(),
            new InstallmentCalculator(),
        );
    }

    /**
     * @param  array<int, int>  $expectedInstallments
     */
    #[DataProvider('validQuotationCases')]
    public function testQuoteValidCases(
        int $credits,
        int $creditBalance,
        int $numberOfInstallments,
        int $expectedBase,
        int $expectedCreditBalance,
        int $expectedTotal,
        array $expectedInstallments,
    ): void {
        $result = $this->service->quote($credits, $creditBalance, $numberOfInstallments);

        $this->assertSame($expectedBase, $result['base']);
        $this->assertSame($expectedCreditBalance, $result['creditBalance']);
        $this->assertSame($expectedTotal, $result['total']);
        $this->assertSame($expectedInstallments, $result['installments']);
        $this->assertSame($result['total'], array_sum($result['installments']));
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function validQuotationCases(): array
    {
        return [
            '1. Không có số dư, đóng 1 đợt (10 tín chỉ = 4.500.000đ)' => [
                10,
                0,
                1,
                4_500_000,
                0,
                4_500_000,
                [4_500_000],
            ],
            '2. Có số dư cấn trừ, chia đều 3 đợt' => [
                10,
                900_000,
                3,
                4_500_000,
                900_000,
                3_600_000,
                [1_200_000, 1_200_000, 1_200_000],
            ],
            '3. Số dư lớn hơn học phí, tổng phải đóng bằng 0' => [
                2,
                1_000_000,
                2,
                900_000,
                1_000_000,
                0,
                [0, 0],
            ],
            '4. Biên tối đa 12 đợt' => [
                12,
                0,
                12,
                5_400_000,
                0,
                5_400_000,
                array_fill(0, 12, 450_000),
            ],
            '5. Số dư lẻ làm chia không hết, phần dư cộng vào đợt đầu' => [
                1,
                1,
                3,
                450_000,
                1,
                449_999,
                [150_000, 150_000, 149_999],
            ],
            '6. Số tín chỉ âm được tính là 0 (theo mục 6.2 SRS)' => [
                -3,
                0,
                1,
                0,
                0,
                0,
                [0],
            ],
            '7. Số dư âm được tính là 0 (theo mục 6.2 SRS)' => [
                2,
                -500_000,
                1,
                900_000,
                0,
                900_000,
                [900_000],
            ],
        ];
    }

    #[DataProvider('invalidQuotationCases')]
    public function testQuoteInvalidCases(
        int $credits,
        int $creditBalance,
        int $numberOfInstallments,
    ): void {
        $this->expectException(InvalidArgumentException::class);
        $this->service->quote($credits, $creditBalance, $numberOfInstallments);
    }

    /**
     * @return array<string, array<int, int>>
     */
    public static function invalidQuotationCases(): array
    {
        return [
            'Số đợt bằng 0 (nhỏ hơn biên 1)' => [10, 0, 0],
            'Số đợt bằng 13 (vượt biên 12)' => [10, 0, 13],
        ];
    }
}