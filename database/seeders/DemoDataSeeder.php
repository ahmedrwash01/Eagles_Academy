<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Shared\Database\Seeders\DemoDataSeeder as SharedDemoDataSeeder;
use Illuminate\Database\Seeder;

final class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(SharedDemoDataSeeder::class);
    }
}
