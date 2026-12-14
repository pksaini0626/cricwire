<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\State;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

class IndiaStatesCitiesSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/India-States-Cities.json');
        if (!File::exists($path)) {
            $this->command?->error("Missing JSON file: {$path}");
            return;
        }

        $data = json_decode(File::get($path), true);
        $states = $data['states'] ?? [];

        foreach ($states as $stateData) {
            $state = State::updateOrCreate(
                ['name' => $stateData['name']],
                [
                    'code' => $stateData['code'] ?? null,
                    'country' => 'India',
                ]
            );

            $cities = $stateData['cities'] ?? [];
            foreach ($cities as $cityName) {
                $cityName = trim((string) $cityName);
                if ($cityName === '') {
                    continue;
                }

                City::firstOrCreate([
                    'state_id' => $state->id,
                    'name' => $cityName,
                ]);
            }

            Cache::forget("cities_state_{$state->id}");
        }

        Cache::forget('states_india');

        $this->command?->info('Seeded ' . State::count() . ' states and ' . City::count() . ' cities.');
    }
}
