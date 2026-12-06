<?php

declare(strict_types=1);

namespace App\Modules\Complaints\Database\Factories;

use App\Modules\Academy\Models\Branch;
use App\Modules\Complaints\Enums\ComplaintSource;
use App\Modules\Complaints\Enums\ComplaintStatus;
use App\Modules\Complaints\Enums\ComplaintType;
use App\Modules\Complaints\Models\Complaint;
use App\Modules\Complaints\Models\ComplaintCategory;
use App\Modules\Players\Models\Guardian;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Complaint> */
final class ComplaintFactory extends Factory
{
    protected $model = Complaint::class;

    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'guardian_id' => Guardian::factory(),
            'player_id' => null,
            'reference' => 'NS-'.now()->format('md').'-'.fake()->unique()->numerify('####'),
            'type' => ComplaintType::Complaint,
            'category_id' => ComplaintCategory::factory(),
            'subject' => fake()->sentence(4),
            'body' => fake()->paragraph(),
            'status' => ComplaintStatus::New,
            'source' => ComplaintSource::App,
            'replied_by' => null,
            'replied_at' => null,
        ];
    }
}
