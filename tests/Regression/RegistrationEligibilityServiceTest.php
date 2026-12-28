<?php

declare(strict_types=1);

namespace Tests\Regression;

use App\Services\CreditLoadPolicy;
use App\Services\PrerequisiteChecker;
use App\Services\RegistrationEligibilityService;
use App\Services\ScheduleConflictChecker;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\Stubs\CourseResultProviderStub;

final class RegistrationEligibilityServiceTest extends TestCase
{
    /**
     * @param  array<int, array{weekday: int, start_time: string, end_time: string}>  $registeredSlots
     * @param  array{weekday: int, start_time: string, end_time: string}  $candidateSlot
     * @param  array<int, int>  $requiredCourseIds
     * @param  array<int, int>  $passedCourseIds
     */
    #[DataProvider('eligibilityCases')]
    public function testEvaluate(
        int $studentId,
        int $currentCredits,
        int $requestedCredits,
        array $registeredSlots,
        array $candidateSlot,
        array $requiredCourseIds,
        array $passedCourseIds,
        bool $expectedAllowed,
        ?string $expectedCode,
        ?int $expectedTotalCredits = null,
    ): void {
        $stubProvider = new CourseResultProviderStub($passedCourseIds);

        $service = new RegistrationEligibilityService(
            new CreditLoadPolicy(),
            new ScheduleConflictChecker(),
            new PrerequisiteChecker(),
            $stubProvider,
        );

        $result = $service->evaluate(
            $studentId,
            $currentCredits,
            $requestedCredits,
            $registeredSlots,
            $candidateSlot,
            $requiredCourseIds,
        );

        $this->assertSame($expectedAllowed, $result['allowed']);
        $this->assertSame($expectedCode, $result['code']);

        if ($expectedTotalCredits !== null) {
            $this->assertSame($expectedTotalCredits, $result['details']['total_credits'] ?? null);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function eligibilityCases(): array
    {
        $registeredSlots = [
            ['weekday' => 2, 'start_time' => '07:30', 'end_time' => '09:30'],
        ];
        $nonConflictingSlot = ['weekday' => 3, 'start_time' => '07:30', 'end_time' => '09:30'];
        $conflictingSlot    = ['weekday' => 2, 'start_time' => '08:30', 'end_time' => '10:30'];

        return [
            '1. Đầu vào tín chỉ không hợp lệ' => [
                101,
                -3,
                3,
                $registeredSlots,
                $nonConflictingSlot,
                [1, 2],
                [1, 2],
                false,
                'REG_CREDIT_INPUT',
                null,
            ],
            '2. Vượt quá 30 tín chỉ' => [
                101,
                28,
                3,
                $registeredSlots,
                $nonConflictingSlot,
                [1, 2],
                [1, 2],
                false,
                'REG_CREDIT_LIMIT',
                null,
            ],
            '3. Hợp lệ tín chỉ nhưng bị trùng lịch' => [
                101,
                12,
                3,
                $registeredSlots,
                $conflictingSlot,
                [1, 2],
                [1, 2],
                false,
                'REG_SCHEDULE_CONFLICT',
                null,
            ],
            '4. Hợp lệ tín chỉ và lịch học nhưng thiếu môn tiên quyết (Stub)' => [
                101,
                12,
                3,
                $registeredSlots,
                $nonConflictingSlot,
                [1, 2],
                [1],
                false,
                'REG_PREREQUISITE',
                null,
            ],
            '5. Thỏa mãn cả 3 điều kiện (Stub đã đạt đủ tiên quyết)' => [
                101,
                12,
                3,
                $registeredSlots,
                $nonConflictingSlot,
                [1, 2],
                [1, 2],
                true,
                null,
                15,
            ],
        ];
    }
}