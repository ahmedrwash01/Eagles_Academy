<?php

declare(strict_types=1);

namespace App\Modules\PrivateBookings\Database\Seeders;

use App\Modules\PrivateBookings\Enums\PrivateLocation;
use App\Modules\PrivateBookings\Models\PrivatePackage;
use Illuminate\Database\Seeder;

final class PrivatePackageSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            [PrivateLocation::InPitch, 1, '300.00'],
            [PrivateLocation::InPitch, 4, '1100.00'],
            [PrivateLocation::InPitch, 8, '2000.00'],
            [PrivateLocation::Outside, 1, '450.00'],
            [PrivateLocation::Outside, 4, '1700.00'],
            [PrivateLocation::Outside, 8, '3200.00'],
        ];

        foreach ($catalog as [$location, $count, $price]) {
            PrivatePackage::query()->updateOrCreate(
                ['location' => $location, 'sessions_count' => $count],
                ['price' => $price, 'is_active' => true],
            );
        }
    }
}
