<?php

namespace Tests\Unit;

use App\Services\PrerequisiteChecker;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PrerequisiteCheckerTest extends TestCase
{
    public static function prerequisiteCases(): array
    {
        return [
            'all passed' => [[101, 205], [101, 205, 310], true, []],
            'one missing' => [[101, 205], [101], false, [205]],
        ];
    }

    #[DataProvider('prerequisiteCases')]
    public function test_it_checks_prerequisites(array $required, array $passed, bool $satisfied, array $missing): void
    {
        $checker = new PrerequisiteChecker;

        $this->assertSame($satisfied, $checker->isSatisfied($required, $passed));
        $this->assertSame($missing, $checker->missingCourseIds($required, $passed));
    }

    // ===== TV2 - Bich Kha: test case bo sung =====

    public static function tv2PrerequisiteCases(): array
    {
        // required, passed, missing
        return [
            'TC26 khong co tien quyet'   => [[], [1, 2], []],
            'TC27 dat du'                => [[1, 2], [1, 2], []],
            'TC28 dat du va du them'     => [[1, 2], [3, 2, 1], []],
            'TC29 thieu mot mon'         => [[1, 2], [1], [2]],
            'TC30 thieu nhieu mon'       => [[1, 2, 3], [1], [2, 3]],
            'TC31 chua dat mon nao'      => [[1, 2], [], [1, 2]],
            'TC32 lap ma bat buoc thieu' => [[2, 2, 2], [], [2]],
            'TC33 lap ma ca hai dau vao' => [[1, 1, 2, 2], [1, 1], [2]],
        ];
    }

    #[DataProvider('tv2PrerequisiteCases')]
    public function test_hoc_phan_tien_quyet(array $required, array $passed, array $missing): void
    {
        $checker = new PrerequisiteChecker;

        $this->assertSame($missing, $checker->missingCourseIds($required, $passed));
        $this->assertSame($missing === [], $checker->isSatisfied($required, $passed));
    }
}
