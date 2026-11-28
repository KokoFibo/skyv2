<?php

namespace Database\Seeders;

use App\Models\Package;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'kokonacci@gmail.com'],
            [
                'name' => 'Anton Phan',
                'password' => Hash::make('12345678'),
                'role' => 'super_admin',
                'is_active' => true,
                'email_verified_at' => now(),
            ],
        );

        if (Package::count() === 0) {
            $now = now();
            $rows = [
                ['Standard Package 15-20', 4500000, '<ul><li>Editorial monthly plan</li><li>15 Instagram Feed, 4 Series Instagram Story (5 pg/series)</li><li>Digital campaign (optional)</li><li>Copywriting</li><li>15x Instagram Feed posting, 4x Instagram Story posting</li><li>Facebook &amp; Instagram integration</li><li>Advertising placement from FB Ads Manager (budget not included)</li><li>Monthly content report, Monthly Ads report</li></ul>'],
                ['Corporate Package 30-40', 9000000, '<ul><li>Editorial monthly plan</li><li>30 Instagram Feed, 8 Series Instagram Story (5 pg/series)</li><li>Digital campaign (optional)</li><li>Copywriting</li><li>30x Instagram Feed posting, 8x Instagram Story posting</li><li>Facebook &amp; Instagram integration</li><li>Advertising placement from FB Ads Manager (budget not included)</li><li>Monthly content report, Monthly Ads report</li></ul>'],
                ['UMKM 12 with Photography', 3500000, '<ul><li>Editorial monthly plan</li><li>12 Instagram Feed, 4 Series Instagram Story (3 pg/series)</li><li>Copywriting</li><li>12x Instagram Feed posting, 4x Instagram Story posting</li><li>Max 3 Ads proposals with FB Ads Manager (budget and payment method not included)</li><li>Monthly content report</li></ul>'],
            ];
            foreach ($rows as [$name, $price, $description]) {
                Package::create(['name' => $name, 'price' => $price, 'description' => $description]);
            }
        }
    }
}
