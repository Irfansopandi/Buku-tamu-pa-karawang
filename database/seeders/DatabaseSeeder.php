<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        // Seed Admin Utama
        \App\Models\Admin::firstOrCreate(
            ['email' => 'Admin@pa.com'],
            [
                'name' => 'Admin PA',
                'password' => \Illuminate\Support\Facades\Hash::make('password'),
                'is_active' => true,
            ]
        );

        // Seed Officer Utama
        \App\Models\Officer::firstOrCreate(
            ['email' => 'agus@test.com'],
            [
                'name' => 'agus',
                'password' => \Illuminate\Support\Facades\Hash::make('password'),
                'is_active' => true,
            ]
        );

        // Seed Default Services / Layanan
        $services = [
            ['name' => 'Pihak', 'is_active' => true, 'sort_order' => 1],
            ['name' => 'Saksi', 'is_active' => true, 'sort_order' => 2],
            ['name' => 'Kuasa Hukum', 'is_active' => true, 'sort_order' => 3],
            ['name' => 'Tamu', 'is_active' => true, 'sort_order' => 4],
        ];
        foreach ($services as $service) {
            \App\Models\Service::firstOrCreate(
                ['name' => $service['name']],
                $service
            );
        }

        // Seed Default Settings
        \App\Models\Setting::firstOrCreate(
            ['key' => 'welcome_pdf'],
            ['value' => '/storage/settings/MajPOAeFsCLLVxUSSB7B2OzwyuGU4aWa7FdJigPJ.pdf']
        );
        \App\Models\Setting::firstOrCreate(
            ['key' => 'tutorial_youtube_url'],
            ['value' => 'https://www.youtube.com/live/jaD-Ej-9LFg?si=czi_NcSgUGYx-BAd']
        );

        // Catatan: Data pengunjung (visitors, visits, visit_members) sengaja dikosongkan untuk mode produksi bersih.
        // Jika butuh data dummy untuk testing grafik, jalankan manual: php artisan db:seed --class=DummyVisitSeeder
    }
}
