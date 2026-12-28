<?php

declare(strict_types=1);

namespace Tests\Support\Stubs;

use App\Contracts\CourseResultProvider;

final class CourseResultProviderStub implements CourseResultProvider
{
    /**
     * @param  array<int, int>  $passedCourseIds
     */
    public function __construct(
        private readonly array $passedCourseIds = [],
    ) {}

    /**
     * @return array<int, int>
     */
    public function passedCourseIds(int $studentId): array
    {
        return $this->passedCourseIds;
    }
}