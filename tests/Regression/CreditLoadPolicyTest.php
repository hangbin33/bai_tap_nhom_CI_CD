<?php

namespace Tests\Unit;

use App\Services\CreditLoadPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CreditLoadPolicyTest extends TestCase
{
    public static function creditCases(): array
    {
        return [
            'ordinary accepted registration' => [12, 3, true, null, 15],
            'ordinary rejected registration' => [28, 5, false, 'REG_CREDIT_LIMIT', 33],
        ];
    }

    #[DataProvider('creditCases')]
    public function test_it_evaluates_sample_credit_cases(
        int $current,
        int $requested,
        bool $allowed,
        ?string $code,
        int $total,
    ): void {
        $result = (new CreditLoadPolicy)->evaluate($current, $requested);

        $this->assertSame($allowed, $result['allowed']);
        $this->assertSame($code, $result['code']);
        $this->assertSame($total, $result['total_credits']);
        $this->assertSame(30, $result['max_credits']);
    }

    // ===== TV2 - Bich Kha: test case bo sung =====

    public static function tv2CreditCases(): array
    {
        // current, requested, allowed, code
        return [
            'TC01 duoi gioi han'       => [12, 3, true, null],
            'TC02 bien duoi 29'        => [26, 3, true, null],
            'TC03 dung bien 30'        => [27, 3, true, null],
            'TC04 bien tren 31'        => [28, 3, false, 'REG_CREDIT_LIMIT'],
            'TC05 lon hon han 30'      => [30, 5, false, 'REG_CREDIT_LIMIT'],
            'TC06 hien tai bang 0'     => [0, 3, true, null],
            'TC07 hien tai am'         => [-1, 3, false, 'REG_CREDIT_INPUT'],
            'TC08 them bang 0'         => [12, 0, false, 'REG_CREDIT_INPUT'],
            'TC09 them am'             => [12, -3, false, 'REG_CREDIT_INPUT'],
        ];
    }

    #[DataProvider('tv2CreditCases')]
    public function test_gioi_han_tin_chi(int $current, int $requested, bool $allowed, ?string $code): void
    {
        $result = (new CreditLoadPolicy)->evaluate($current, $requested);

        $this->assertSame($allowed, $result['allowed']);
        $this->assertSame($code, $result['code']);
    }

    public function test_TC10_du_lieu_tra_ve_day_du(): void
    {
        $result = (new CreditLoadPolicy)->evaluate(12, 3);

        $this->assertSame(12, $result['current_credits']);
        $this->assertSame(3, $result['requested_credits']);
        $this->assertSame(15, $result['total_credits']);
        $this->assertSame(30, $result['max_credits']);
    }
}
