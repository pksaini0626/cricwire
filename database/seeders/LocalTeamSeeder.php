<?php

namespace Database\Seeders;

use App\Models\LocalTeam;
use App\Models\LocalTeamMember;
use App\Models\LocalUserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class LocalTeamSeeder extends Seeder
{
    public function run(): void
    {
        $teamsData = [
            [
                'name' => 'Spartan Club Delhi',
                'slug' => 'spartan-club-delhi',
                'city' => 'New Delhi',
                'state' => 'Delhi',
                'coach_name' => 'Rajeshwar Singh',
                'captain' => [
                    'name' => 'Aarav Sharma',
                    'email' => 'aarav.spartan@cricwire.test',
                    'username' => 'aarav_spartan',
                    'playing_role' => 'Batsman',
                    'batting_style' => 'Right-hand bat',
                    'bowling_style' => 'Right-arm offbreak',
                ],
                'vice_captain' => [
                    'name' => 'Vikramjit Gill',
                    'email' => 'vikram.spartan@cricwire.test',
                    'username' => 'vikram_spartan',
                    'playing_role' => 'All Rounder',
                    'batting_style' => 'Right-hand bat',
                    'bowling_style' => 'Right-arm medium',
                ],
                'squad' => [
                    ['name' => 'Rohan Verma', 'playing_role' => 'Wicket Keeper', 'verified' => true, 'email' => 'rohan.spartan@cricwire.test', 'username' => 'rohan_spartan', 'batting_style' => 'Right-hand bat', 'bowling_style' => null],
                    ['name' => 'Karan Malhotra', 'playing_role' => 'Batsman', 'verified' => true, 'email' => 'karan.spartan@cricwire.test', 'username' => 'karan_spartan', 'batting_style' => 'Left-hand bat', 'bowling_style' => null],
                    ['name' => 'Siddharth Nair', 'playing_role' => 'Batsman', 'verified' => false],
                    ['name' => 'Ankit Yadav', 'playing_role' => 'All Rounder', 'verified' => true, 'email' => 'ankit.spartan@cricwire.test', 'username' => 'ankit_spartan', 'batting_style' => 'Left-hand bat', 'bowling_style' => 'Slow left-arm orthodox'],
                    ['name' => 'Deepak Chauhan', 'playing_role' => 'Bowler', 'verified' => true, 'email' => 'deepak.spartan@cricwire.test', 'username' => 'deepak_spartan', 'batting_style' => 'Right-hand bat', 'bowling_style' => 'Right-arm fast-medium'],
                    ['name' => 'Harshvardhan Tiwari', 'playing_role' => 'Bowler', 'verified' => false],
                    ['name' => 'Manish Rawat', 'playing_role' => 'Bowler', 'verified' => false],
                    ['name' => 'Nitin Joshi', 'playing_role' => 'Bowler', 'verified' => false],
                    ['name' => 'Pranav Kapoor', 'playing_role' => 'Batsman', 'verified' => false],
                ],
            ],
            [
                'name' => 'Cricket Force Mumbai',
                'slug' => 'cricket-force-mumbai',
                'city' => 'Mumbai',
                'state' => 'Maharashtra',
                'coach_name' => 'Amol Deshmukh',
                'captain' => [
                    'name' => 'Siddhesh Kulkarni',
                    'email' => 'siddhesh.force@cricwire.test',
                    'username' => 'siddhesh_force',
                    'playing_role' => 'Batsman',
                    'batting_style' => 'Right-hand bat',
                    'bowling_style' => null,
                ],
                'vice_captain' => [
                    'name' => 'Omkar Sawant',
                    'email' => 'omkar.force@cricwire.test',
                    'username' => 'omkar_force',
                    'playing_role' => 'Bowler',
                    'batting_style' => 'Right-hand bat',
                    'bowling_style' => 'Right-arm fast',
                ],
                'squad' => [
                    ['name' => 'Aditya Joshi', 'playing_role' => 'Wicket Keeper', 'verified' => true, 'email' => 'aditya.force@cricwire.test', 'username' => 'aditya_force', 'batting_style' => 'Left-hand bat', 'bowling_style' => null],
                    ['name' => 'Prathamesh Patil', 'playing_role' => 'Batsman', 'verified' => true, 'email' => 'prathamesh.force@cricwire.test', 'username' => 'prathamesh_force', 'batting_style' => 'Right-hand bat', 'bowling_style' => null],
                    ['name' => 'Rishabh Shetty', 'playing_role' => 'All Rounder', 'verified' => true, 'email' => 'rishabh.force@cricwire.test', 'username' => 'rishabh_force', 'batting_style' => 'Right-hand bat', 'bowling_style' => 'Right-arm legbreak'],
                    ['name' => 'Tanmay Gokhale', 'playing_role' => 'All Rounder', 'verified' => false],
                    ['name' => 'Yashwant Shinde', 'playing_role' => 'Bowler', 'verified' => true, 'email' => 'yashwant.force@cricwire.test', 'username' => 'yashwant_force', 'batting_style' => 'Left-hand bat', 'bowling_style' => 'Left-arm medium-fast'],
                    ['name' => 'Nikhil Parab', 'playing_role' => 'Bowler', 'verified' => false],
                    ['name' => 'Saurabh More', 'playing_role' => 'Bowler', 'verified' => false],
                    ['name' => 'Kunal Bhosale', 'playing_role' => 'Batsman', 'verified' => false],
                    ['name' => 'Tejas Salunkhe', 'playing_role' => 'Batsman', 'verified' => false],
                ],
            ],
            [
                'name' => 'Royal Strikers Bangalore',
                'slug' => 'royal-strikers-bangalore',
                'city' => 'Bengaluru',
                'state' => 'Karnataka',
                'coach_name' => 'Venkatesh Prasad',
                'captain' => [
                    'name' => 'Karthik Gowda',
                    'email' => 'karthik.royal@cricwire.test',
                    'username' => 'karthik_royal',
                    'playing_role' => 'Batsman',
                    'batting_style' => 'Right-hand bat',
                    'bowling_style' => null,
                ],
                'vice_captain' => [
                    'name' => 'Prashanth Hegde',
                    'email' => 'prashanth.royal@cricwire.test',
                    'username' => 'prashanth_royal',
                    'playing_role' => 'All Rounder',
                    'batting_style' => 'Left-hand bat',
                    'bowling_style' => 'Right-arm medium',
                ],
                'squad' => [
                    ['name' => 'Nikhil Rao', 'playing_role' => 'Wicket Keeper', 'verified' => true, 'email' => 'nikhil.royal@cricwire.test', 'username' => 'nikhil_royal', 'batting_style' => 'Right-hand bat', 'bowling_style' => null],
                    ['name' => 'Suhas Bhat', 'playing_role' => 'Batsman', 'verified' => true, 'email' => 'suhas.royal@cricwire.test', 'username' => 'suhas_royal', 'batting_style' => 'Left-hand bat', 'bowling_style' => null],
                    ['name' => 'Darshan Shetty', 'playing_role' => 'Batsman', 'verified' => false],
                    ['name' => 'Varun Kamath', 'playing_role' => 'All Rounder', 'verified' => true, 'email' => 'varun.royal@cricwire.test', 'username' => 'varun_royal', 'batting_style' => 'Right-hand bat', 'bowling_style' => 'Right-arm offbreak'],
                    ['name' => 'Abhishek Murthy', 'playing_role' => 'Bowler', 'verified' => true, 'email' => 'abhishek.royal@cricwire.test', 'username' => 'abhishek_royal', 'batting_style' => 'Right-hand bat', 'bowling_style' => 'Right-arm fast'],
                    ['name' => 'Chetan Naik', 'playing_role' => 'Bowler', 'verified' => false],
                    ['name' => 'Raghavendra Pai', 'playing_role' => 'Bowler', 'verified' => false],
                    ['name' => 'Manoj Kulkarni', 'playing_role' => 'Bowler', 'verified' => false],
                    ['name' => 'Harish Acharya', 'playing_role' => 'Batsman', 'verified' => false],
                ],
            ],
            [
                'name' => 'Super Kings Chennai',
                'slug' => 'super-kings-chennai',
                'city' => 'Chennai',
                'state' => 'Tamil Nadu',
                'coach_name' => 'Lakshmipathy Balaji',
                'captain' => [
                    'name' => 'Aravind Subramanian',
                    'email' => 'aravind.csk@cricwire.test',
                    'username' => 'aravind_csk',
                    'playing_role' => 'Wicket Keeper',
                    'batting_style' => 'Right-hand bat',
                    'bowling_style' => null,
                ],
                'vice_captain' => [
                    'name' => 'Vigneshwaran R',
                    'email' => 'vignesh.csk@cricwire.test',
                    'username' => 'vignesh_csk',
                    'playing_role' => 'All Rounder',
                    'batting_style' => 'Left-hand bat',
                    'bowling_style' => 'Slow left-arm orthodox',
                ],
                'squad' => [
                    ['name' => 'Praveen Kumar', 'playing_role' => 'Batsman', 'verified' => true, 'email' => 'praveen.csk@cricwire.test', 'username' => 'praveen_csk', 'batting_style' => 'Right-hand bat', 'bowling_style' => null],
                    ['name' => 'Sathish Narayanan', 'playing_role' => 'Batsman', 'verified' => true, 'email' => 'sathish.csk@cricwire.test', 'username' => 'sathish_csk', 'batting_style' => 'Left-hand bat', 'bowling_style' => null],
                    ['name' => 'Dinesh Babu', 'playing_role' => 'Batsman', 'verified' => false],
                    ['name' => 'ashwin Sundar', 'playing_role' => 'All Rounder', 'verified' => true, 'email' => 'ashwin.csk@cricwire.test', 'username' => 'ashwin_csk', 'batting_style' => 'Right-hand bat', 'bowling_style' => 'Right-arm offbreak'],
                    ['name' => 'Naveen Raj', 'playing_role' => 'Bowler', 'verified' => true, 'email' => 'naveen.csk@cricwire.test', 'username' => 'naveen_csk', 'batting_style' => 'Right-hand bat', 'bowling_style' => 'Right-arm fast-medium'],
                    ['name' => 'Gokul Krishnan', 'playing_role' => 'Bowler', 'verified' => false],
                    ['name' => 'Murali Natarajan', 'playing_role' => 'Bowler', 'verified' => false],
                    ['name' => 'Senthil Vel', 'playing_role' => 'Bowler', 'verified' => false],
                    ['name' => 'Bala Murugan', 'playing_role' => 'Batsman', 'verified' => false],
                ],
            ],
            [
                'name' => 'Rising Stars Kolkata',
                'slug' => 'rising-stars-kolkata',
                'city' => 'Kolkata',
                'state' => 'West Bengal',
                'coach_name' => 'Sourav Chatterjee',
                'captain' => [
                    'name' => 'Subham Banerjee',
                    'email' => 'subham.kolkata@cricwire.test',
                    'username' => 'subham_kolkata',
                    'playing_role' => 'Batsman',
                    'batting_style' => 'Left-hand bat',
                    'bowling_style' => 'Right-arm medium',
                ],
                'vice_captain' => [
                    'name' => 'Anirban Sen',
                    'email' => 'anirban.kolkata@cricwire.test',
                    'username' => 'anirban_kolkata',
                    'playing_role' => 'Bowler',
                    'batting_style' => 'Right-hand bat',
                    'bowling_style' => 'Right-arm fast',
                ],
                'squad' => [
                    ['name' => 'Ritwik Das', 'playing_role' => 'Wicket Keeper', 'verified' => true, 'email' => 'ritwik.kolkata@cricwire.test', 'username' => 'ritwik_kolkata', 'batting_style' => 'Right-hand bat', 'bowling_style' => null],
                    ['name' => 'Debashish Roy', 'playing_role' => 'Batsman', 'verified' => true, 'email' => 'debashish.kolkata@cricwire.test', 'username' => 'debashish_kolkata', 'batting_style' => 'Right-hand bat', 'bowling_style' => null],
                    ['name' => 'Sayan Ghosh', 'playing_role' => 'Batsman', 'verified' => false],
                    ['name' => 'Arindam Bose', 'playing_role' => 'All Rounder', 'verified' => true, 'email' => 'arindam.kolkata@cricwire.test', 'username' => 'arindam_kolkata', 'batting_style' => 'Left-hand bat', 'bowling_style' => 'Slow left-arm orthodox'],
                    ['name' => 'kaushik Mitra', 'playing_role' => 'Bowler', 'verified' => true, 'email' => 'kaushik.kolkata@cricwire.test', 'username' => 'kaushik_kolkata', 'batting_style' => 'Right-hand bat', 'bowling_style' => 'Right-arm legbreak'],
                    ['name' => 'Pritam Saha', 'playing_role' => 'Bowler', 'verified' => false],
                    ['name' => 'Tathagata Pal', 'playing_role' => 'Bowler', 'verified' => false],
                    ['name' => 'Soumya Dutta', 'playing_role' => 'All Rounder', 'verified' => false],
                    ['name' => 'Ayan Chakraborty', 'playing_role' => 'Batsman', 'verified' => false],
                ],
            ],
            [
                'name' => 'Thunderbolts Ahmedabad',
                'slug' => 'thunderbolts-ahmedabad',
                'city' => 'Ahmedabad',
                'state' => 'Gujarat',
                'coach_name' => 'Parthiv Patel',
                'captain' => [
                    'name' => 'chirag Desai',
                    'email' => 'chirag.ahm@cricwire.test',
                    'username' => 'chirag_ahm',
                    'playing_role' => 'All Rounder',
                    'batting_style' => 'Left-hand bat',
                    'bowling_style' => 'Slow left-arm orthodox',
                ],
                'vice_captain' => [
                    'name' => 'Jayesh Jadeja',
                    'email' => 'jayesh.ahm@cricwire.test',
                    'username' => 'jayesh_ahm',
                    'playing_role' => 'Batsman',
                    'batting_style' => 'Right-hand bat',
                    'bowling_style' => null,
                ],
                'squad' => [
                    ['name' => 'Urvi Patel', 'playing_role' => 'Wicket Keeper', 'verified' => true, 'email' => 'urvi.ahm@cricwire.test', 'username' => 'urvi_ahm', 'batting_style' => 'Left-hand bat', 'bowling_style' => null],
                    ['name' => 'Harshil Mehta', 'playing_role' => 'Batsman', 'verified' => true, 'email' => 'harshil.ahm@cricwire.test', 'username' => 'harshil_ahm', 'batting_style' => 'Right-hand bat', 'bowling_style' => null],
                    ['name' => 'Krunal Trivedi', 'playing_role' => 'Batsman', 'verified' => false],
                    ['name' => 'Dhruv Pandya', 'playing_role' => 'All Rounder', 'verified' => true, 'email' => 'dhruv.ahm@cricwire.test', 'username' => 'dhruv_ahm', 'batting_style' => 'Right-hand bat', 'bowling_style' => 'Right-arm fast-medium'],
                    ['name' => 'Siddharth Gohil', 'playing_role' => 'Bowler', 'verified' => true, 'email' => 'siddharth.ahm@cricwire.test', 'username' => 'siddharth_ahm', 'batting_style' => 'Right-hand bat', 'bowling_style' => 'Right-arm fast'],
                    ['name' => 'Mayank Solanki', 'playing_role' => 'Bowler', 'verified' => false],
                    ['name' => 'Rohan Parmar', 'playing_role' => 'Bowler', 'verified' => false],
                    ['name' => 'Nisarg Bhatt', 'playing_role' => 'Bowler', 'verified' => false],
                    ['name' => 'Vatsal Shah', 'playing_role' => 'Batsman', 'verified' => false],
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
                if (! empty($player['verified'])) {
                    $user = $this->firstOrCreatePlayerUser($player, $data['city']);
                    LocalTeamMember::firstOrCreate(
                        ['local_team_id' => $team->id, 'user_id' => $user->id],
                        [
                            'player_name' => $user->name,
                            'is_verified' => true,
                            'role_in_team' => 'player',
                            'playing_role' => $player['playing_role'],
                            'status' => 'active',
                        ]
                    );
                } else {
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
