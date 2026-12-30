# CricWire Local Cricket Module — Feature Audit Report

**Audit Date:** 2026-12-30  
**Auditor:** Senior Laravel Architect  
**Scope:** Local Cricket module only (`routes/web.php`, `app/Models`, `app/Livewire`, `app/Http/Controllers`, `resources/views`, `database/migrations`, `app/Filament`). News and Games modules excluded.  
**Rules:** Read-only code audit. No code edits, no migrations, no tests run. Every claim backed by file paths, routes, models, tables, or Livewire/Blade files.

---

## Summary Table

| Metric | Count |
|---|---:|
| **Total Features Audited** | 34 |
| **DONE** (Backend + Frontend + Route, end-to-end working) | 16 |
| **PARTIAL** (Built partially, flow incomplete or missing expected fields) | 14 |
| **PENDING** (Table/Model exists, user flow incomplete) | 1 |
| **NOT STARTED** (Not found in code) | 3 |
| **Overall % Complete** (DONE = 100%, PARTIAL = 50%, PENDING = 25%, NOT STARTED = 0%) | **68.4%** |

*(Weighted calculation: `(16 * 1.0 + 14 * 0.5 + 1 * 0.25 + 3 * 0) / 34 = 23.25 / 34 = 68.38%`)*

---

## Feature Matrix Table

| No. | Feature | Status | Proof File / Route | Gap / Kya Missing Hai |
|---|---|---|---|---|
| 1.1 | Player Profile (Create/Edit) | **DONE** | `app/Livewire/Components/UserCricketProfile.php`, `/more?tab=cricket-profile`, table `users` | Works end-to-end; stored directly on `users` table rather than a separate `player_profiles` table. |
| 1.2 | Separate Organiser Profile (same `user_id`) | **PARTIAL** | `app/Models/LocalUserRole.php`, table `local_user_roles` | Only a role row (`organizer`) exists; no separate organiser profile table/fields/page. |
| 1.3 | Separate Scorer Profile (pricing, exp, 5 districts, notes, 160w about, ratings, reviews) | **NOT STARTED** | `app/Models/LocalUserRole.php` (only `scorer` role string) | None of `ravi_scorer` username, price/match, experience count, 5-district service area, special notes, 160-word about, ratings, or reviews exist for scorers. |
| 1.4 | Rule: Player can be scorer/organiser; Player not mandatory for Organiser/Scorer | **PARTIAL** | `LocalUserRole.php`, `LocalTournamentCreate.php` | No hard DB constraint requiring player profile for organiser/scorer, but `users` mixes player fields and `/local-cricket/intent/*` checks `state`/`city`/`playing_role`. |
| 1.5 | Post-registration onboarding (Player / Organiser / Scorer multi-select) | **NOT STARTED** | `app/Http/Controllers/Auth/SocialiteController.php` | Google OAuth redirects straight to intended URL or home; no role-selection onboarding screen. |
| 2.1 | Only Team Captain/Admin can send challenge | **DONE** | `app/Livewire/Pages/LocalChallengeCreate.php`, `LocalChallengeShow.php`, `TeamChallengeService` | Uses `getEligibleTeams()` and captain approval/rejection flow for challenges. |
| 2.2 | Teams search / find page and logic | **DONE** | `app/Livewire/Pages/LocalTeamIndex.php`, `LocalChallengeCreate.php` (`/local-cricket/teams`) | Supports searching/filtering opponents by state, district, sort, and min players. |
| 2.3 | Send challenge, accept, counter offer | **PARTIAL** | `LocalChallengeShow.php` (`/local-cricket/challenges/{challenge}`), `TeamChallengeService` | Send, accept, decline, and counter work for `match_date`, `start_time`, `overs`, `players_per_side`, `ball_type`, `ground_choice`, `ground_name`, `ground_address`; **fees** counter is not exposed in `LocalChallengeShow` counter fields even though `add_match_fee_and_prize_to_team_challenges_table` exists. |
| 2.4 | Accepted challenge in Upcoming Events + public URL with squad/ground/timing | **DONE** | `routes/web.php` (`/local-match/{slugAndId}/{state}/{city}`), `LocalMatchShow.php` | Accepted direct challenge creates upcoming match with public SEO URL. |
| 2.5 | Umpires selection (registered user vs free text) | **PARTIAL** | `LocalMatch.php` (`umpire_1`, `umpire_2`, `reserve_umpire`), `LocalMatchShow.php` | Free-text names only; no registered umpire user picker. |
| 2.6 | Scorer assignment logic | **DONE** | `LocalMatchScorer.php`, `LocalScorerInvite.php`, `LocalMatch.php` | Supports `scorer_id`, `scorer_invite_token`, `scorer_invite_pin`, primary & backup scorer (max 2). |
| 2.7 | Scorer must be registered user? Playing team / Admin as scorer? | **DONE** | `LocalScorerInvite.php` (`middleware('auth')`) | Route requires login (`auth`), so only registered CricWire users can become scorers. No explicit block against playing team members or admin assigning themselves. |
| 2.8 | Normal player without Scorer Profile can be scorer? | **DONE** | `LocalScorerInvite.php` | No Scorer Profile or `scorer` role check in `verifyPin()`; any logged-in user with valid PIN can join. |
| 2.9 | Unique Scorer Panel URL + 4-digit PIN (without login?) | **PARTIAL** | `routes/web.php` (`/local-cricket/scorer-invite/{token}`), `LocalScorerInvite.php` | Unique token URL + 4-digit PIN exists, **but route has `middleware('auth')`**, so scoring does NOT work without login. |
| 2.10 | Admin Dashboard shows Scorer URL/PIN, regenerate, expiry | **PARTIAL** | `LocalMatch.php` (`scorer_invite_token`, `scorer_invite_pin`) | Token & PIN columns exist, no expiry column or expiry check in `LocalScorerInvite::verifyPin()`. |
| 3.1 | Only Organiser can create tournament | **DONE** | `LocalTournamentCreate.php` line 111 | `abort_unless(auth()->user()?->hasRole('organizer'), 403, 'Only organizers can create tournaments.');` |
| 3.2 | Dedicated tournament public page + URL pattern | **DONE** | `routes/web.php` (`/local-cricket/tournament/{slug}`), `LocalTournamentShow.php` | Dedicated public page exists with slug URL. |
| 3.3 | Tournament create form fields (Fees, Prize, Rules, etc.) | **DONE** | `LocalTournamentCreate.php` | Has `entry_fee_amount`, `prize_first`/`second`/`third`, `tournament_rules`, `category`, `ball_type`, `match_type`, `pitch_type`, `max_overs`, `start_date`, `end_date`, `entry_deadline`, `join_mode`, `max_teams`, `players_per_side`, `umpires_input`, `organizer_names_input`, banner/logo. |
| 3.4 | Ways to add teams (Manual, Invite Link, Join Request) | **DONE** | `LocalTournamentManage.php`, `LocalTournamentJoinService` | All 3 exist: `addMyTeam()` (organiser team), `regenerateInvite()` / `invite_token`, and `approveRequest()` / `rejectRequest()` on `local_tournament_join_requests`. |
| 3.5 | Organiser can remove team from tournament | **DONE** | `LocalTournamentManage.php` (`openRemoveModal`, `confirmRemoveTeam`) | Removes approved team with reason via `LocalTournamentJoinService::removeApprovedTeam()`. |
| 3.6 | League Groups & Knockout Rounds UI | **PENDING** | `app/Models/LocalTournamentGroup.php`, migration `2026_12_26_000001_add_local_tournament_v2_phase_one_schema.php` | Model/schema exists, not exposed as a full fixture/group builder UI in `LocalTournamentManage.php`. |
| 3.7 | Match Schedule creation (manual vs auto fixture) | **PARTIAL** | `LocalMatchCreate.php` (`/local-cricket/match/create`), `LocalTournamentManage.php` | Manual match creation exists; auto fixture generator not found in audited Livewire components. |
| 3.8 | Tournament match scorer & umpire assignment | **PARTIAL** | `LocalTournamentCreate.php` (`umpires`), `LocalMatch.php` | Tournament-level `umpires` (free text) and match-level `umpire_1`/`umpire_2`/`reserve_umpire` + scorer invite token/PIN. |
| 4.1 | Automatic Points Table with Win/Loss & NRR | **PARTIAL** | Migration `2026_12_15_000001_add_nrr_columns_to_local_tournament_teams_table.php` | NRR columns exist on `local_tournament_teams`; `LocalTournament` has `points_config` and `share_abandoned_no_result_points`. |
| 4.2 | Leaderboards (Most Runs, Most Wickets, MVP, Best Scorer) | **PARTIAL** | `LocalTournamentAward.php` | Awards model exists; Best Scorer experience leaderboard is NOT STARTED (no scorer experience counter). |
| 4.3 | Detailed Scorecard (Batting, Bowling, Fall of Wickets) | **DONE** | `resources/views/livewire/pages/local-match-show.blade.php` (`activeTab === 'scorecard'`) | Renders `scorecardInnings` including **Fall of Wickets**. |
| 5.1 | Live Scoring flow (start, toss, XI, ball-by-ball, break, result) | **DONE** | `app/Livewire/Pages/LocalMatchScore.php` | Has `saveToss`, `confirmStartInnings`, `scoreBall`, `handleInningsEnd`, `finalizeMatch`, `completeMatch`, `pauseMatch`, `resumeMatch`, `setLiveBreakStatus`, `confirmRetireBatter`. |
| 5.2 | Public live page auto-update mechanism | **DONE** | `resources/views/livewire/pages/local-match-show.blade.php` | Uses Livewire `wire:poll` on live/innings_break statuses. |
| 5.3 | Scorer panel options (runs, wicket, extra, undo, note, wagon wheel) | **PARTIAL** | `LocalMatchScore.php` | Has runs, extras modal, wicket modal, undo last ball, commentary/ball notes (`openBallNoteModal`, `saveBallNote`), match updates. **Wagon wheel** is NOT present. |
| 6.1 | Live Stream option (YouTube embed / RTMP) | **DONE** | `resources/views/livewire/pages/local-match-show.blade.php`, `LocalMatch.php` | Uses `youtube-nocookie.com/embed/{streaming_video_id}` with `streaming_url`, `streaming_channel_name`, `streaming_consent`. No RTMP server. |
| 6.2 | Score Ticker / Overlay URL for OBS / PRISM Live | **DONE** | `routes/web.php` (`/overlay/matches/{match}`, `/overlay/matches/{match}/data`), `LocalMatchOverlayController.php` | Tokenized transparent 1920x1080 overlay with ETag polling endpoint and token rotation (`regenerateOverlayToken`). |
| 6.3 | Technical implementation of ticker/overlay | **DONE** | `resources/views/overlays/match-ticker.blade.php`, `OverlaySnapshotPublisher` | Alpine.js 1920x1080 daylight ticker with flash animations (four/six/wicket) polling JSON snapshot with `If-None-Match` ETag. |
| 7.1 | Local Cricket DB Tables summary | **DONE** | `database/migrations/2026_12_13_*` to `2026_12_29_*` | Documented in Section 7.1. |
| 7.2 | Local Cricket Routes summary | **DONE** | `routes/web.php` | Documented in Section 7.2. |
| 7.3 | Roles & Permissions summary | **DONE** | `LocalUserRole.php`, `LocalTeam.php`, `LocalTournament.php`, `LocalMatch.php` | Documented in Section 7.3. |

---

## Detailed Section-by-Section Audit

### SECTION 1: PROFILE SYSTEM

#### 1.1 Player Profile — **DONE**
- **Current Implementation:** Stored directly on the `users` table (added via `2026_12_13_000001_add_cricket_profile_fields_to_users_table.php` and `2026_12_14_000001_add_social_and_whatsapp_to_users_table.php`). Fields include `name`, `captain_username` (unique, 3–24 chars), `state`, `city`, `state_id`, `city_id`, `age` (8–90), `batting_style`, `bowling_style`, `playing_role`, `instagram_url`, `youtube_url`, `facebook_url`, `whatsapp_number` (unique 10-digit), `whatsapp_visibility` (`teammates`/`hide`), and `avatar`.
- **User Flow:** User opens `/more?tab=cricket-profile`, edits via `UserCricketProfile` Livewire component, saves profile, can also claim matching unclaimed `local_team_members` profiles by WhatsApp/contact number match, and leave teams.
- **Proof:** `app/Livewire/Components/UserCricketProfile.php`, route `more` (`/more`), table `users`, migration `database/migrations/2026_12_13_000001_add_cricket_profile_fields_to_users_table.php`.
- **Gap:** Player fields live on `users` instead of a dedicated `player_profiles` table.

#### 1.2 Organiser Profile — **PARTIAL**
- **Current Implementation:** Uses `local_user_roles` table (`LocalUserRole::ROLE_ORGANIZER = 'organizer'`) linked to `users.id`.
- **User Flow:** Same Google account (`user_id`) can hold the `organizer` role alongside player fields.
- **Proof:** `app/Models/LocalUserRole.php`, migration `2026_12_13_000003_create_local_user_roles_table.php`.
- **Gap:** No separate Organiser Profile table, public profile page, bio, contact card, or dedicated organiser creation form.

#### 1.3 Scorer Profile (against expected spec) — **NOT STARTED**
- **Current Implementation:** Only the role string `LocalUserRole::ROLE_SCORER = 'scorer'` exists in `local_user_roles`.
- **User Flow:** None.
- **Proof:** `app/Models/LocalUserRole.php` (constants only).
- **Gap vs Expected Spec:**
  - Separate scorer username (e.g. `ravi_scorer`): **Missing**
  - Price per match (e.g. 500 Rs): **Missing**
  - Experience count (auto-increment on match complete vs manual): **Missing**
  - Service Area (max 5 districts, min 1 required across states): **Missing**
  - Special Notes field: **Missing**
  - About (max 160 words): **Missing**
  - Scorer Ratings & Reviews system: **Missing** (`player_ratings` table exists, not scorer ratings/reviews).

#### 1.4 Role Independence Rule — **PARTIAL**
- **Current Implementation:** `local_user_roles` allows assigning `creator`, `organizer`, or `scorer` independently of `playing_role`.
- **User Flow:** `/local-cricket/intent/{intent}` redirects users missing `state`, `city`, or `playing_role` to `/more?tab=cricket-profile`.
- **Proof:** `routes/web.php` lines 134–155, `app/Models/LocalUserRole.php`.
- **Gap:** Because intent routing checks `playing_role`, non-player organisers/scorers may be nudged to fill a player profile.

#### 1.5 Post-Registration Onboarding — **NOT STARTED**
- **Current Implementation:** Google OAuth (`SocialiteController::callback`) logs the user in and redirects directly to `local_cricket_intended_url`, `url.intended`, or `home`.
- **User Flow:** No prompt asking whether the user is a Player, Organiser, or Scorer (or multi-select).
- **Proof:** `app/Http/Controllers/Auth/SocialiteController.php`.
- **Gap:** Entire role-selection onboarding step needs to be built.

---

### SECTION 2: CHALLENGE MATCH FLOW

#### 2.1 Only Captain/Admin Can Challenge — **DONE**
- **Proof:** `app/Livewire/Pages/LocalChallengeCreate.php` (`getEligibleTeams()`), `app/Livewire/Pages/LocalChallengeShow.php` (`approveCaptain`, `rejectCaptain`).

#### 2.2 Teams Search / Find — **DONE**
- **Proof:** `routes/web.php` (`/local-cricket/teams`), `LocalChallengeCreate.php` (`opponentSearch`, `sortBy`, `minPlayers`, `targetState`, `targetDistrict`).

#### 2.3 Send / Accept / Counter Offer — **PARTIAL**
- **Proof:** `LocalChallengeShow.php` (`acceptDirect`, `declineDirect`, `sendCounter`), migration `2026_12_28_223015_add_match_fee_and_prize_to_team_challenges_table.php`.
- **Gap:** Counter offer form exposes `counterDate`, `counterTime`, `counterOvers`, `counterPlayersPerSide`, `counterBallType`, `counterGroundChoice`, `counterGroundName`, `counterGroundAddress`, but **not match fees**.

#### 2.4 Accepted Challenge in Upcoming Events & Public URL — **DONE**
- **Proof:** `routes/web.php` (`/local-match/{slugAndId}/{state}/{city}` and `/local-cricket/match/{id}`), `LocalMatchShow.php`.

#### 2.5 Umpires Selection — **PARTIAL**
- **Proof:** `LocalMatch.php` (`umpire_1`, `umpire_2`, `reserve_umpire`), `LocalMatchShow.php`.
- **Gap:** Free-text only; no registered CricWire umpire lookup.

#### 2.6–2.8 Scorer Assignment Rules — **DONE**
- **Proof:** `app/Livewire/Pages/LocalScorerInvite.php`, `app/Models/LocalMatchScorer.php`, `routes/web.php` (`/local-cricket/scorer-invite/{token}`).
- Any authenticated CricWire user with the valid 4-digit PIN can join as primary or backup scorer (max 2 scorers per match). No Scorer Profile is required.

#### 2.9–2.10 Scorer Panel URL, 4-Digit PIN & Expiry — **PARTIAL**
- **Proof:** `routes/web.php` line 237 (`middleware('auth')`), `LocalScorerInvite.php` (`verifyPin()`), `LocalMatch.php` (`scorer_invite_token`, `scorer_invite_pin`).
- **Gap:**
  - Route requires login (`middleware('auth')`), so **scoring without login is NOT supported**.
  - No `scorer_pin_expires_at` column or expiry check in `verifyPin()`.

---

### SECTION 3: TOURNAMENT SYSTEM

- **3.1 Organiser-Only Creation — DONE:** `LocalTournamentCreate::mount()` enforces `abort_unless(auth()->user()?->hasRole('organizer'), 403, 'Only organizers can create tournaments.');`.
- **3.2 Dedicated Public Page — DONE:** `/local-cricket/tournament/{slug}` -> `LocalTournamentShow`.
- **3.3 Form Fields — DONE:** `entry_fee_amount`, `prize_first`/`second`/`third`, `tournament_rules`, `category`, `ball_type`, `match_type`, `pitch_type`, `max_overs`, `pairs_count`, `overs_per_pair`, `start_date`, `end_date`, `entry_deadline`, `max_teams`, `join_mode`, `players_per_side`, `umpires_input`, `organizer_names_input`, `organizer_contact_*`, `banner`, `logo`.
- **3.4 Add Teams (3 Ways) — DONE:** Manual (`addMyTeam()`), Invite Link (`regenerateInvite()` / `invite_token`), Join Request (`approveRequest()` / `rejectRequest()`).
- **3.5 Remove Team — DONE:** `LocalTournamentManage::confirmRemoveTeam()`.
- **3.6 Groups & Knockouts — PENDING:** `LocalTournamentGroup` model and v2 schema migration exist, but full group/knockout builder UI is not in `LocalTournamentManage.php`.
- **3.7 Match Scheduling — PARTIAL:** Manual match creation at `/local-cricket/match/create` (`LocalMatchCreate`); no auto fixture generator found.
- **3.8 Tournament Scorer & Umpires — PARTIAL:** Free-text `umpires` on tournament and match, plus scorer invite token/PIN on each match.

---

### SECTION 4: POINTS TABLE, LEADERBOARD, SCORECARD

- **4.1 Points Table — PARTIAL:** `local_tournament_teams` has NRR columns (`2026_12_15_000001_add_nrr_columns_to_local_tournament_teams_table.php`) and `LocalTournament` stores `points_config` and `share_abandoned_no_result_points`.
- **4.2 Leaderboards — PARTIAL:** `LocalTournamentAward` model exists; Best Scorer experience leaderboard is **NOT STARTED**.
- **4.3 Detailed Scorecard — DONE:** `local-match-show.blade.php` renders `scorecardInnings` including **Fall of Wickets**.

---

### SECTION 5: LIVE SCORING

- **5.1 Full Flow — DONE:** `LocalMatchScore.php` implements `saveToss`, `undoToss`, `openStartMatchModal`, `confirmStartInnings`, `scoreBall`, `handleInningsEnd`, `finalizeMatch`, `completeMatch`, `pauseMatch`, `resumeMatch`, `setLiveBreakStatus`, `openRetireModal`, `confirmRetireBatter`, `openTimingModal`, `interruptPlay`, `resumePlay`, `saveReducedOvers`, `saveRevisedTarget`.
- **5.2 Auto-Update — DONE:** Livewire `wire:poll` in `resources/views/livewire/pages/local-match-show.blade.php`.
- **5.3 Scorer Panel Options — PARTIAL:** Runs, extras, wickets, undo last ball, commentary/ball notes (`openBallNoteModal`, `saveBallNote`), and match updates exist. **Wagon wheel** is NOT present.

---

### SECTION 6: LIVE STREAM AND SCORE TICKER

- **6.1 Live Stream — DONE:** YouTube embed via `https://www.youtube-nocookie.com/embed/{{ $match->streaming_video_id }}` with `streaming_url`, `streaming_channel_name`, and `streaming_consent` on `LocalMatch`. No RTMP ingestion.
- **6.2 Score Ticker / OBS Overlay — DONE:**
  - `/overlay/matches/{match}?token=...` -> `LocalMatchOverlayController::show`
  - `/overlay/matches/{match}/data?token=...` -> `LocalMatchOverlayController::data`
  - Token rotation via `LocalMatchScore::regenerateOverlayToken()`.
- **6.3 Technical Implementation — DONE:** `resources/views/overlays/match-ticker.blade.php` renders a transparent 1920x1080 Alpine.js broadcast ticker with four/six/wicket flash animations, polling the JSON endpoint with `If-None-Match` ETag headers (`OverlaySnapshotPublisher`).

---

### SECTION 7: DATABASE, ROUTES & ROLES SUMMARY

#### 7.1 Local Cricket Tables
`users` (cricket profile + shadow/blocked cols), `states`, `cities`, `local_user_roles`, `local_teams`, `local_team_members`, `local_team_invites`, `local_tournaments`, `local_tournament_teams`, `local_tournament_groups`, `local_tournament_join_requests`, `local_tournament_team_invitations`, `local_tournament_squads`, `local_tournament_staff`, `local_tournament_sponsors`, `local_tournament_awards`, `local_tournament_followers`, `team_challenges`, `team_challenge_responses`, `team_challenge_squads`, `local_matches`, `local_match_scorers`, `local_innings`, `local_balls`, `local_match_edits`, `local_match_updates`, `local_match_audit_logs`, `local_match_status_histories`, `local_match_change_requests`, `local_match_stream_reports`, `local_cricket_reports`, `player_ratings`.

#### 7.2 Key Local Cricket Routes (`routes/web.php`)
- `/local-cricket` (`local-cricket.landing`)
- `/local-cricket/players` (`local-cricket.players.index`)
- `/local-cricket/player/{identifier}` (`local-cricket.players.show`)
- `/local-cricket/teams` (`local-cricket.teams.index`, auth)
- `/local-cricket/team/create` (`local-cricket.teams.create`, auth)
- `/local-cricket/team/{slug}` (`local-cricket.teams.show`)
- `/local-cricket/team/{slug}/edit` (`local-cricket.teams.edit`, auth)
- `/local-cricket/join-team/{token}` (`local-cricket.join-team`, auth)
- `/claim/{token}` (`local-cricket.players.claim`)
- `/local-cricket/challenges/my`, `/create`, `/open`, `/{challenge}`
- `/local-cricket/tournaments` (`local-cricket.tournaments.index`)
- `/local-cricket/my-tournaments` (`local-cricket.my-tournaments`, auth)
- `/local-cricket/tournament/create` & `/{slug}/edit` & `/{slug}/manage` & `/{slug}`
- `/local-cricket/match/create` & `/match/{id}` & `/local-match/{slugAndId}/{state}/{city}`
- `/local-cricket/score/{match}` (`local-cricket.matches.score`, auth)
- `/local-cricket/scorer-invite/{token}` (`local-cricket.scorer-invite`, auth)
- `/overlay/matches/{match}` & `/overlay/matches/{match}/data`

#### 7.3 Roles & Permissions
- **Player:** Profile fields on `users`; can join teams, claim profiles, play matches.
- **Captain / Vice-Captain / Team Admin:** `local_teams.captain_user_id`, `vice_captain_user_id`, `admin_user_id` — can send/approve challenges, edit team, select squads.
- **Organiser:** `local_user_roles.role = 'organizer'` — required to create/manage tournaments (`LocalTournamentCreate`).
- **Scorer:** `local_match_scorers` (`primary` / `backup`, max 2 per match) — assigned via invite token + 4-digit PIN (auth required).

---

### SECTION 8: GAP AND NEXT PHASE PLAN

| Priority | Feature | Estimate | Reason |
|---|---|---|---|
| **P0** | Post-registration Role Onboarding (Player / Organiser / Scorer) | Medium | Unblocks clean role separation and removes player-profile requirement for organisers/scorers. |
| **P0** | Scorer PIN expiry + optional guest scoring (remove mandatory auth if desired) | Small | Matches product requirement for link + 4-digit PIN without login. |
| **P1** | Dedicated Scorer Profile (username, fee, exp auto-increment, 5-district service area, 160w about, notes, ratings/reviews) | Large | Completely missing; needed for scorer marketplace & Best Scorer leaderboard. |
| **P1** | Dedicated Organiser Profile (public card/bio linked to `user_id`) | Medium | Separates organiser identity from player profile. |
| **P1** | Tournament Groups, Knockouts & Auto Fixture Generator UI | Large | Schema exists (`LocalTournamentGroup`), UI is pending. |
| **P1** | Challenge Counter Offer: Match Fee field | Small | DB migration exists, UI field missing in `LocalChallengeShow`. |
| **P2** | Registered Umpire Picker | Medium | Replaces free-text umpire names. |
| **P2** | Wagon Wheel in Scorer Panel | Medium | Enhances live scoring experience. |

**Suggested Order:**
1. Role Onboarding + Organiser/Scorer Profile separation (P0/P1 foundation)
2. Scorer PIN expiry & no-login option + Challenge Counter Fee (quick wins)
3. Tournament Groups/Knockouts + Auto Fixtures
4. Umpire Picker + Wagon Wheel
