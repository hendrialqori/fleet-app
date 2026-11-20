<?php

namespace Database\Factories;

use App\Models\FindingReport;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<FindingReport>
 */
class FindingReportFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $period = fake()->dateTimeBetween('-1 month')->format('Y-m-d');

        return [
            'file_path' => FindingReport::DIRECTORY."/form-temuan-monitoring-cartrack-{$period}-".Str::random(FindingReport::SUFFIX_LENGTH).'.pdf',
        ];
    }
}
