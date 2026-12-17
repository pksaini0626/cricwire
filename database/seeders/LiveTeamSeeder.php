<?php

namespace Database\Seeders;

use App\Models\LocalTeam;
use App\Models\LocalTeamMember;
use App\Models\LocalUserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class LiveTeamSeeder extends Seeder
{
    public function run(): void
    {
        $teamsData = [
            [
                'name' => 'Saini Strikers XI',
                'slug' => 'saini-strikers-xi',
                'city' => 'Jaipur',
                'state' => 'Rajasthan',
                'coach_name' => 'Rajendra Saini',
                'captain' => [
                    'name' => 'Prashant Saini',
                    'email' => 'pksaini67@gmail.com',
                    'username' => 'pksaini67',
                    'playing_role' => 'Batsman',
                    'batting_style' => 'Right-hand bat',
                    'bowling_style' => 'Right-arm offbreak',
                ],
                'vice_captain' => [
                    'name' => 'Vikram Rathore',
                    'email' => 'vikram.saini@cricwire.test',
                    'username' => 'vikram_saini',
                    'playing_role' => 'All Rounder',
                    'batting_style' => 'Right-hand bat',
                    'bowling_style' => 'Right-arm medium',
                ],
                'squad' => [
                    ['name' => 'Rohan Sharma', 'playing_role' => 'Wicket Keeper', 'verified' => false],
                    ['name' => 'Karan Verma', 'playing_role' => 'Batsman', 'verified' => false],
                    ['name' => 'Ankit Meena', 'playing_role' => 'Batsman', 'verified' => false],
                    ['name' => 'Deepak Choudhary', 'playing_role' => 'All Rounder', 'verified' => false],
                    ['name' => 'Harshvardhan Singh', 'playing_role' => 'Bowler', 'verified' => false],
                    ['name' => 'Manish Jangid', 'playing_role' => 'Bowler', 'verified' => false],
                    ['name' => 'Nitin Agarwal', 'playing_role' => 'Bowler', 'verified' => false],
                    ['name' => 'Pranav Tiwari', 'playing_role' => 'Bowler', 'verified' => false],
                    ['name' => 'Siddharth Pareek', 'playing_role' => 'Batsman', 'verified' => false],
                ],
            ],
            [
                'name' => 'Royal Challengers Jaipur',
                'slug' => 'royal-challengers-jaipur',
                'city' => 'Jaipur',
                'state' => 'Rajasthan',
                'coach_name' => 'Mahendra Singh',
                'captain' => [
                    'name' => 'PK Saini',
                    'email' => 'pksaini0626@gmail.com',
                    'username' => 'pksaini0626',
                    'playing_role' => 'All Rounder',
                    'batting_style' => 'Right-hand bat',
                    'bowling_style' => 'Right-arm medium',
                ],
                'vice_captain' => [
                    'name' => 'Aditya Shekhawat',
                    'email' => 'aditya.rcj@cricwire.test',
                    'username' => 'aditya_rcj',
                    'playing_role' => 'Batsman',
                    'batting_style' => 'Left-hand bat',
                    'bowling_style' => null,
                ],
                'squad' => [
                    ['name' => 'Rahul Kumawat', 'playing_role' => 'Wicket Keeper', 'verified' => false],
                    ['name' => 'Saurabh Gupta', 'playing_role' => 'Batsman', 'verified' => false],
                    ['name' => 'Tanmay Joshi', 'playing_role' => 'Batsman', 'verified' => false],
                    ['name' => 'Yashwant Solanki', 'playing_role' => 'All Rounder', 'verified' => false],
                    ['name' => 'Nikhil Bhardwaj', 'playing_role' => 'Bowler', 'verified' => false],
                    ['name' => 'Kunal Chauhan', 'playing_role' => 'Bowler', 'verified' => false],
                    ['name' => 'Tejas Khatri', 'playing_role' => 'Bowler', 'verified' => false],
                    ['name' => 'Rishabh Yadav', 'playing_role' => 'Bowler', 'verified' => false],
                    ['name' => 'Arjun Mishra', 'playing_role' => 'Batsman', 'verified' => false],
                ],
            ],
            [
                'name' => 'Maurya Warriors XI',
                'slug' => 'maurya-warriors-xi',
                'city' => 'Lucknow',
                'state' => 'Uttar Pradesh',
                'coach_name' => 'Suresh Maurya',
                'captain' => [
                    'name' => 'Pushpa Maurya',
                    'email' => 'pushpamaurya1094@gmail.com',
                    'username' => 'pushpamaurya1094',
                    'playing_role' => 'Batsman',
                    'batting_style' => 'Right-hand bat',
                    'bowling_style' => 'Right-arm offbreak',
                ],
                'vice_captain' => [
                    'name' => 'Aman Tiwari',
                    'email' => 'aman.maurya@cricwire.test',
                    'username' => 'aman_maurya',
                    'playing_role' => 'All Rounder',
                    'batting_style' => 'Right-hand bat',
                    'bowling_style' => 'Right-arm fast-medium',
                ],
                'squad' => [
                    ['name' => 'Vivek Pandey', 'playing_role' => 'Wicket Keeper', 'verified' => false],
                    ['name' => 'Shubham Verma', 'playing_role' => 'Batsman', 'verified' => false],
                    ['name' => 'Gaurav Srivastava', 'playing_role' => 'Batsman', 'verified' => false],
                    ['name' => 'Akash Dubey', 'playing_role' => 'All Rounder', 'verified' => false],
                    ['name' => 'Mohit Singh', 'playing_role' => 'Bowler', 'verified' => false],
                    ['name' => 'Pankaj Yadav', 'playing_role' => 'Bowler', 'verified' => false],
                    ['name' => 'Ravi Shankar', 'playing_role' => 'Bowler', 'verified' => false],
                    ['name' => 'Sandeep Kumar', 'playing_role' => 'Bowler', 'verified' => false],
                    ['name' => 'Alok Tripathi', 'playing_role' => 'Batsman', 'verified' => false],
                ],
            ],
        ];

        foreach ($teamsData as $data) {
            $captain = $this->firstOrCreatePlayerUser($data['captain'], $data['city']);
            $viceCaptain = $this->firstOrCreatePlayerUser($data['vice_captain'], $data['city']);

            LocalUserRole::firstOrCreate([
                'user_id' => $captain->id,
                'role' => 'creator',
            ]);

            $team = LocalTeam::firstOrCreate(
                ['slug' => $data['slug']],
                [
                    'name' => $data['name'],
                    'team_token' => Str::random(24),
                    'city' => $data['city'],
                    'state' => $data['state'],
                    'captain_user_id' => $captain->id,
                    'vice_captain_user_id' => $viceCaptain->id,
                    'coach_name' => $data['coach_name'],
                    'created_by_user_id' => $captain->id,
                    'created_by' => $captain->id,
                ]
            );

            // Captain
            LocalTeamMember::firstOrCreate(
                ['local_team_id' => $team->id, 'user_id' => $captain->id],
                [
                    'player_name' => $captain->name,
                    'is_verified' => true,
                    'role_in_team' => 'captain',
                    'playing_role' => $data['captain']['playing_role'],
                    'status' => 'active',
                ]
            );

            // Vice Captain
            LocalTeamMember::firstOrCreate(
                ['local_team_id' => $team->id, 'user_id' => $viceCaptain->id],
                [
                    'player_name' => $viceCaptain->name,
                    'is_verified' => true,
                    'role_in_team' => 'vice_captain',
                    'playing_role' => $data['vice_captain']['playing_role'],
                    'status' => 'active',
                ]
            );

            // Remaining 9 squad players (11 total)
            foreach ($data['squad'] as $player) {
                LocalTeamMember::firstOrCreate(
                    ['local_team_id' => $team->id, 'user_id' => null, 'player_name' => $player['name']],
                    [
                        'is_verified' => false,
                        'role_in_team' => 'player',
                        'playing_role' => $player['playing_role'],
                        'status' => 'active',
                    ]
                );
            }
        }
    }

    private function firstOrCreatePlayerUser(array $player, string $city): User
    {
        return User::firstOrCreate(
            ['email' => $player['email']],
            [
                'name' => $player['name'],
                'captain_username' => $player['username'],
                'password' => Hash::make('Password@123'),
                'city' => $city,
                'playing_role' => $player['playing_role'],
                'batting_style' => $player['batting_style'] ?? null,
                'bowling_style' => $player['bowling_style'] ?? null,
            ]
        );
    }
}
