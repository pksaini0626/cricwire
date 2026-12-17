# CricWire Local Match Flow - Implementation Audit and Pending Roadmap

**Last Updated:** 17 Dec 2026  
**Codebase Branch:** `main`  
**Latest Commit:** `d8d25dc` (`feat: add local match player row partial view`)  
**Uncommitted Changes:** None (`git status --short` returned empty)  
**Audit Scope:** Read-only inspection of models, migrations, Livewire components, Blade views, services, policies, mail, commands, Filament resources, routes, and tests.

---

## Table of Contents
1. [Executive Summary](#1-executive-summary)
2. [Product Scope and Connected Modules](#2-product-scope-and-connected-modules)
3. [Roles](#3-roles)
4. [End-to-End User Flows](#4-end-to-end-user-flows)
5. [Page Inventory](#5-page-inventory)
6. [Frontend Documentation](#6-frontend-documentation)
7. [Backend Documentation](#7-backend-documentation)
8. [Database Schema](#8-database-schema)
9. [Status Lifecycle](#9-status-lifecycle)
10. [Permission Matrix](#10-permission-matrix)
11. [Notification Matrix](#11-notification-matrix)
12. [Public Match ID and URL](#12-public-match-id-and-url)
13. [Local Match Page Feature Audit](#13-local-match-page-feature-audit)
14. [Venue, Reschedule and Cancel Audit](#14-venue-reschedule-and-cancel-audit)
15. [Streaming and YouTube Compliance Audit](#15-streaming-and-youTube-compliance-audit)
16. [Awards and Points Table Audit](#16-awards-and-points-table-audit)
17. [Scorer Phase Readiness](#17-scorer-phase-readiness)
18. [Tests](#18-tests)
19. [Known Bugs, Risks and Technical Debt](#19-known-bugs-risks-and-technical-debt)
20. [Master Feature Status Table](#20-master-feature-status-table)
21. [Pending Roadmap](#21-pending-roadmap)
22. [Open Questions for Product Owner](#22-open-questions-for-product-owner)
23. [Appendix](#23-appendix)

---

## 1. Executive Summary

### What Local Cricket Features Exist Today
CricWire has a substantial Phase 1 Local Cricket foundation built with Livewire, Laravel, and Filament:
- **Player Cricket Profile & Location**: State/city/district selection (`StateCitySelector`, `UserCricketProfile`), playing roles, and WhatsApp visibility.
- **Teams & Squads**: Team creation (`LocalTeamCreate`), editing (`LocalTeamEdit`), squad management up to 15 players (`LocalTeamShow`), unverified/name-only players, captain/vice-captain roles, and token-based join links (`LocalTeamJoin`).
- **Challenges (Direct & Open)**: Direct team challenges with captain approval, counter-offers, contact privacy, open challenges (`LocalOpenChallenges`), and tentative/final squad locking (`TeamChallengeService`, `LocalChallengeCreate`, `LocalChallengeShow`).
- **Tournaments**: Tournament creation (`LocalTournamentCreate`), team entry/join requests with exact playing-squad selection (`LocalTournamentShow`), slot invites, and fixture creation.
- **Local Match Public Page**: Canonical SEO URLs with 5-digit `public_id` starting at `54120`, black score box (venue pending, scheduled with countdown, cancelled), share/WhatsApp, tabs (Scorecard, Squads, Match Info, Venue, Match Staff, Points Table), venue setup, reschedule/cancel requests, direct cancel, YouTube-only streaming with consent and click-to-load `youtube-nocookie`, and Man of the Match.
- **Scorer Panel (MVP)**: A partial 1st-innings-only ball-by-ball scorer (`LocalMatchScore`) with active-scorer heartbeat/handoff.
- **Admin (Filament)**: Dashboard, Organiser management, Report moderation, Local Match stream removal/cancel, and Team Challenge moderation.

### What Is Fully Working
- Team creation, squad management (up to 15 players, verified + unverified), and join token requests.
- Direct & open challenge lifecycle, counter-offers, acceptance, contact privacy, expiry/reminder cron (`challenges:expire-and-remind`).
- Auto-creation of `LocalMatch` upon challenge acceptance with unique `public_id >= 54120`.
- Canonical URL routing (`/local-match/{slugAndId}/{state}/{city}`) and slug/city mismatch redirects.
- Challenge & tournament venue editing permissions, direct cancel, and YouTube streaming validation/consent/embed.
- 33 automated tests (162 assertions) across 5 test files pass.

### What Is Partial
- **Scorer Panel (`LocalMatchScore`)**: 1st innings only, free-text player names, no toss, no 2nd innings/target, no over/wicket limit enforcement, no NRR trigger.
- **Local Match Page (`LocalMatchShow`)**: Scorecard tab hardcodes `"Match not started yet."`; black score box has no live/innings-break/completed score display; tournament `selected_player_ids` not read in Squads tab; challenge squad ignores `selection_type = 'final'` and `is_extra = false`.
- **Reschedule/Cancel Requests**: Request submission works, but pending requests are invisible on `LocalMatchShow` (only on `LocalCricketDashboard`), and rejecting a request does not notify the requester.
- **NRR & Points Table**: `LocalCricketNrrService` is implemented and unit-tested, but has **zero callers** in the app.

### What Is Pending / Broken
- **Broken**: `LocalMatchService::notifyUsers()` passes `'message'`/`'data'` to `UserNotification::create()` (which expects `'body'`) and passes a `string` instead of `TeamChallenge` to `TeamChallengeNotificationMail`, causing **all match notification emails to silently fail**.
- **Broken**: `LocalMatchShow` Points Table tab reads `$t->pivot->played/won/lost/nrr` which are neither loaded in `LocalTournament::teams()->withPivot(...)` nor matching the actual DB columns (`matches_played`, `wins`, `losses`, `net_run_rate`).
- **Broken**: `LocalMatch::canonicalUrl()` falls back to `route('local-cricket.match.show')` (singular) when `public_id` is null, but the route is `local-cricket.matches.show` (plural).
- **Not Started**: Toss update UI/action, batting/bowling/fall-of-wickets scorecard tables, auto-awards (`Most Runs` / `Most Wickets` — `autoAwards()` is a stub).

### Biggest Blockers Before Scorer Panel Phase
1. **Broken `LocalMatchService::notifyUsers()`** (silent email failures and wrong `UserNotification` attributes).
2. **Missing Toss Update flow** (no UI or backend action to record toss winner/decision).
3. **Missing Scorecard & Multi-Innings Persistence** (`LocalMatchScore` is 1st-innings-only with free-text names; `LocalMatchShow` never reads `LocalInning`/`LocalBall`).
4. **Status Mismatch Between Challenge (`scheduled`/`venue_pending`) and Tournament/Standalone (`upcoming`)** (`LocalMatchScore::scoreBall()` only transitions `upcoming` -> `live`).
5. **Security/Permission Gaps** (`LocalTeamShow::sendEmailInvite()`, `LocalTournamentShow::submitJoinRequest()`, `LocalMatchScore::completeMatch()`, and missing `isLocalBlocked()` checks).

### Overall Readiness for Scorer Phase
**~55% Ready.**  
**Reason:** The upstream flows (Teams, Challenges, Tournaments, `LocalMatch` creation, `public_id`, Venue, Streaming, and `local_innings`/`local_balls` tables) are largely built and tested, and a 1st-innings scorer MVP exists. However, critical notification bugs, status mismatches (`upcoming` vs `scheduled`), missing toss/2nd-innings/player-linked scorecard logic, and disconnected `LocalMatchShow` scorecard/points-table views must be resolved before the full Scorer Panel phase can ship.

---

## 2. Product Scope and Connected Modules

1. **Player Profile, State & City/District**: `User` stores `state`, `city`, `age`, `playing_role`, `batting_style`, `bowling_style`, `whatsapp_number`, `captain_username`. `UserCricketProfile` + `StateCitySelector` update these. `LocalTeamIndex`, `LocalChallengeCreate`, `LocalOpenChallenges`, and `LocalCricketDashboard` use `Auth::user()->city`/`state` to filter nearby teams and open challenges.
2. **Team Creation & Team Squad**: `LocalTeamCreate` creates `LocalTeam` (auto-granting `creator` role, generating `slug` and `team_token`). `LocalTeamShow` manages up to 15 `LocalTeamMember`s (registered `User`s or unverified name-only players) and captain/vice-captain roles.
3. **Challenge a Team, Counter Offer & Acceptance**: `LocalChallengeCreate` -> `TeamChallengeService::createChallenge()` creates a `TeamChallenge` (`direct` or `open`) and tentative `TeamChallengeSquad`. `LocalChallengeShow` handles captain approval, counter-offers (`TeamChallengeResponse`), and acceptance.
4. **Open Challenges**: `LocalChallengeCreate` (`mode = 'open'`) -> `LocalOpenChallenges` & `LocalCricketDashboard`. Interested teams submit `TeamChallengeResponse` (`type = 'interest'`); challenger leadership selects one, converting it to `accepted`.
5. **Tournament Creation**: Organisers (`organizer` role) create `LocalTournament` via `LocalTournamentCreate` with format (`LocalMatchType`), `players_per_side`, `entry_deadline`, and rules.
6. **Tournament Team Entry & Playing Squad Selection**: Captains submit `LocalTournamentJoinRequest` with exact `players_per_side` `selected_player_ids` on `LocalTournamentShow`. Organisers accept into `local_tournament_teams` pivot and create `LocalMatch` fixtures.
7. **Local Match Page**: `LocalMatchShow` (`/local-match/{slugAndId}/{state}/{city}`) displays match header, black score box, tabs, venue setup, reschedule/cancel, YouTube streaming, and Man of the Match.
8. **Future Scorer Assignment & Scorer Panel**: `LocalMatchScorer` (`primary`/`backup`) and `local_matches.scorer_id` link scorers. `LocalMatchScore` (`/local-cricket/score/{match}`) provides the 1st-innings MVP scorer.

---

## 3. Roles

| Role | Where Defined / Checked | Capabilities |
|---|---|---|
| **Guest visitor** | Unauthenticated (`routes/web.php`) | View landing, organise info, report page, tournaments index/show, public `LocalMatchShow`, report stream. |
| **Logged in player** | `auth` middleware, `TeamChallenge::isMember()` | Create profile, join teams, create challenges (needs captain approval if not leadership), view open challenges, submit stream/abuse reports. |
| **Team captain** | `LocalTeam.captain_user_id`, `TeamChallenge::isCaptainOrCreator()` | Manage 15-player squad, assign VC, transfer captaincy, approve/reject player challenges, counter/accept challenges, lock final squad, request reschedule/cancel. |
| **Challenge creator** | `LocalMatch.creator_id`, `LocalMatchPolicy::editVenue()` | Edit venue/date/time for challenge matches, direct cancel before live, add/replace/remove YouTube stream, update MoM. |
| **Opponent captain** | `TeamChallenge.opponentTeam.captain_user_id` | Counter/accept/decline challenges, lock opponent final squad, request reschedule/cancel on `LocalMatchShow`. Cannot edit venue. |
| **Tournament organiser** | `LocalUserRole` (`organizer`), `LocalTournament.organizer_id`, `LocalMatch.organizer_id` | Create/edit tournaments, accept/reject team join requests, create fixtures, assign scorers, edit tournament match venue, direct cancel, approve/reject change requests, update MoM. |
| **Scorer** | `LocalUserRole` (`scorer`), `LocalMatchScorer` (`primary`/`backup`), `LocalMatch.scorer_id` | Access `/local-cricket/score/{match}`, score balls (1st innings MVP), take over/release scoring, add/replace/remove YouTube stream. |
| **Admin** | Filament (`app/Filament/Resources/*`) | View Local Cricket Dashboard, block/unblock organisers, moderate `LocalCricketReport`, remove streams (`LocalMatchResource`), cancel/expire matches & challenges. |

---

## 4. End-to-End User Flows

1. **Team Creation & Squad Management**: `LocalTeamCreate` -> User enters name, state/city (`StateCitySelector`), optional logo/banner -> `LocalTeam` + `LocalUserRole('creator')` + captain `LocalTeamMember` created -> Redirect to `LocalTeamShow` -> Captain adds registered/unverified players (max 15) or shares `team_token` link (`LocalTeamJoin`).
2. **Challenge Creation**: `LocalChallengeCreate` -> Select challenger team, mode (`direct`/`open`), opponent (if direct), date/time/overs/players/ground/rules, tentative squad -> `TeamChallengeService::createChallenge()` -> Status `pending` (if leadership) or `pending_captain_approval` (if member) -> `UserNotification` + `TeamChallengeNotificationMail` sent.
3. **Counter Offer**: `LocalChallengeShow` -> Opponent leadership submits `sendCounter()` -> Prior pending counters marked `superseded`, new `TeamChallengeResponse` (`counter`, `pending`) created, `contact_revealed_at` set -> Challenger leadership notified.
4. **Challenge Acceptance**: `LocalChallengeShow` -> `acceptDirect()` / `acceptCounter()` / `selectInterest()` -> Status set to `accepted` -> `TeamChallengeService::notifyAcceptance()` -> `LocalMatchService::createFromChallenge()` auto-creates `LocalMatch` (`venue_pending`, `public_id >= 54120`).
5. **Local Match Auto-Creation**: Triggered inside `TeamChallengeService::notifyAcceptance()` -> Idempotent on `(source_type='challenge', source_id)` -> Generates `public_id`, `slug`, IST->UTC `starts_at` -> Notifies both teams.
6. **Venue Pending to Scheduled**: `LocalCricketDashboard` top priority card (`?setup=venue`) -> `LocalMatchShow` Venue form -> Creator/Organiser fills ground, state, city, date, time, umpires -> `LocalMatchShow::saveVenue()` -> Status becomes `scheduled` -> `notifyUsers()` called (currently broken for email/notification body).
7. **Public Match Page Viewing**: Guest/User visits `/local-match/{slugAndId}/{state}/{city}` -> `LocalMatchShow::mount()` -> Redirects if slug/state/city mismatch -> Renders header, black score box, tabs.
8. **Reschedule Request**: Captain/Opponent Captain submits `submitChangeRequest()` (`type='reschedule'`, `proposed_date`, `proposed_time`, `reason`) -> `LocalMatchChangeRequest` (`pending`) -> Creator/Organiser sees it on `LocalCricketDashboard` -> `approveChangeRequest()` updates `starts_at` & notifies; `rejectChangeRequest()` marks `rejected` (no notification).
9. **Cancel Request & Direct Cancel**: Opponent/Captain submits `cancel` request on `LocalMatchShow`; Creator/Organiser can `directCancel()` (requires reason, blocks if `live`/`innings_break`/`completed`/`cancelled`) -> Status `cancelled`.
10. **Streaming Link Add/Replace/Remove**: Creator/Organiser/Scorer enters YouTube URL + checks consent -> `LocalMatchShow::saveStreamingLink()` -> `LocalMatchService::extractYouTubeVideoId()` -> Saves `streaming_url`, `streaming_video_id`, `streaming_consent=true` (overwrites existing). `removeStreamingLink()` clears URL/ID/channel.
11. **Tournament Creation to Match**: Organiser creates `LocalTournament` (`LocalTournamentCreate`) -> Accepts teams (`LocalTournamentShow`) -> Creates fixture (`createFixture()`) with Team A, Team B, Scorer 1/2 -> `LocalMatch` (`status='upcoming'`) + `LocalMatchScorer` + `ensureTournamentMatchMetadata()`.
12. **Tournament Team Entry & Playing Squad Selection**: Captain selects team on `LocalTournamentShow` -> Selects exact `players_per_side` players -> `submitJoinRequest()` -> Organiser `acceptJoinRequest()` -> Stores `selected_player_ids` in `local_tournament_teams`.
13. **Man of the Match Update**: Creator/Organiser selects registered player from Team A/B on `LocalMatchShow` Match Info tab -> `saveManOfMatch()` updates `man_of_match_user_id`.
14. **Toss Update**: **Not implemented** in UI or backend.

---

## 5. Page Inventory

| Page | URL / Route | Route Name | Auth | Who Can Access | Purpose | Main UI Sections | Livewire / Blade | Status |
|---|---|---|---|---|---|---|---|---|
| Landing | `/local-cricket` | `local-cricket.landing` | Guest | Everyone | Local cricket entry & contact | Hero, features, contact form | `LocalCricketLanding` | Done |
| Dashboard | `/local-cricket/dashboard` | `local-cricket.dashboard` | Login | Logged-in users | Hub for roles, challenges, matches, requests | Role selector, venue pending card, challenges, change requests, matches | `LocalCricketDashboard` | Partial |
| Teams Index | `/local-cricket/teams` | `local-cricket.teams.index` | Login | Logged-in users | Browse teams in user's city | Area teams, search | `LocalTeamIndex` | Done |
| Team Create | `/local-cricket/team/create` | `local-cricket.teams.create` | Login | Non-blocked users | Create team | Name, State/City, logo, banner | `LocalTeamCreate` | Done |
| Team Show | `/local-cricket/team/{slug}` | `local-cricket.teams.show` | Login | Logged-in users | View/manage squad | Roster (max 15), add player, invite, join requests | `LocalTeamShow` | Done |
| Team Edit | `/local-cricket/team/{slug}/edit` | `local-cricket.teams.edit` | Login | Team creator | Edit team details | Name, location, coach, logo, banner | `LocalTeamEdit` | Done |
| Team Join | `/local-cricket/join-team/{token}` | `local-cricket.join-team` | Login | Logged-in users | Join via token / tournament invite | Join request or slot squad builder | `LocalTeamJoin` | Partial |
| Challenge Create | `/local-cricket/challenges/create` | `local-cricket.challenges.create` | Login | Team members | Create direct/open challenge | 3-step wizard, tentative squad | `LocalChallengeCreate` | Done |
| Open Challenges | `/local-cricket/challenges/open` | `local-cricket.challenges.open` | Login | Logged-in users | Browse open challenges | State/city filter, challenge cards | `LocalOpenChallenges` | Done |
| Challenge Show | `/local-cricket/challenges/{challenge}` | `local-cricket.challenges.show` | Login | Involved teams / any for open | Negotiate, counter, accept, lock squad | Terms, responses, contacts, final squad | `LocalChallengeShow` | Done |
| Tournament Index | `/local-cricket/tournaments` | `local-cricket.tournaments.index` | Guest | Everyone | Browse tournaments | Search, status filter | `LocalTournamentIndex` | Done |
| Tournament Create | `/local-cricket/tournament/create` | `local-cricket.tournaments.create` | Login | `organizer` role | Create tournament | Format, venue, deadline, rules | `LocalTournamentCreate` | Done |
| Tournament Show | `/local-cricket/tournament/{slug}` | `local-cricket.tournaments.show` | Guest | Everyone (actions gated) | View/manage tournament | Info, teams, join requests, fixtures, points table | `LocalTournamentShow` | Done |
| Public Match Page | `/local-match/{slugAndId}/{state}/{city}` | `local-match.public` | Guest | Everyone | Public match centre | Header, black score box, 6 tabs, modals | `LocalMatchShow` | Partial |
| Match Legacy URL | `/local-cricket/match/{id}` | `local-cricket.matches.show` | Guest | Everyone | Legacy ID match view | Same as `LocalMatchShow` | `LocalMatchShow` | Partial |
| Match Create | `/local-cricket/match/create` | `local-cricket.matches.create` | Login | `creator` / `organizer` | Create standalone match | Teams, venue, format | `LocalMatchCreate` | Partial |
| Scorer Panel | `/local-cricket/score/{match}` | `local-cricket.matches.score` | Login | Assigned scorers | Ball-by-ball scoring | Score header, ball buttons, wicket modal | `LocalMatchScore` | Partial |
| Organise Info | `/local-cricket/organise` | `local-cricket.organise` | Guest | Everyone | Static organise guide | Static Blade | `LocalOrganiseMatch` | Done |
| Report Page | `/local-cricket/report` | `local-cricket.report` | Guest | Everyone | Report abuse/fraud | Report form | `LocalCricketReportPage` | Partial |
| Admin Dashboard | `/admin/local-cricket-dashboard` | `filament.admin.pages.local-cricket-dashboard` | Admin | Filament admins | Overview stats & upcoming | Stats cards, upcoming tables | `Filament\Pages\LocalCricketDashboard` | Done |

---

## 6. Frontend Documentation

- **Blade & Livewire**: `LocalMatchShow` (`local-match-show.blade.php`), `partials/local-match-player-row.blade.php`, `components/local-cricket-disclaimer.blade.php`, `LocalCricketDashboard` (`local-cricket-dashboard.blade.php`).
- **AlpineJS Usage**: Used in `local-match-show.blade.php` for Copy Link (`x-data="{ copied: false }"`) and Countdown Timer (`x-data` with `setInterval` every 30s; no destroy cleanup).
- **Black Score Box States**:
  - `cancelled`: Red banner + `cancellation_reason`.
  - `venue_pending`: Amber pill + `"Match accepted. Venue and time to be announced."`.
  - `scheduled`: IST date/time, ground/city/state, AlpineJS countdown.
  - `@else`: Generic fallback printing status + `"Match centre ready for live scorer updates."` (no live score, innings break, or completed result).
- **Tabs & Mobile**: `Scorecard`, `Squads`, `Match Info`, `Venue`, `Match Staff`, `Points Table` (tournament only). Mobile uses `overflow-x-auto no-scrollbar` with `whitespace-nowrap`.
- **Squads & Bench UI**: Dynamic playing squad count + bench/rest of squad. *Bug:* Challenge squad ignores `selection_type='final'` and `is_extra=false`; tournament `selected_player_ids` not read.
- **Player Photo & Initials Fallback**: `local-match-player-row.blade.php` checks `$u->avatar_url` / `profile_photo_path` instead of `$u->avatar`, so registered users always fall back to initials.
- **Captain & WK Badges**: `C` badge checks `team->captain_user_id` or `role_in_team === 'captain'` (ignores match-level `team_a_captain_id`); `WK` badge checks `playing_role`.
- **Share & Copy Link**: Copy button + WhatsApp `wa.me` share link.
- **Watch Live & YouTube Embed**: Click-to-load `"Watch Live"` button (`showStreamPlayer`), `https://www.youtube-nocookie.com/embed/{id}`, no autoplay, channel credit line, disclaimer, Report Stream form.
- **Empty & Loading States**: `LocalMatchShow` has **zero** `wire:loading` indicators. `LocalCricketDashboard` has `wire:loading` on `saveRoles` only.
- **Known UI/Responsive Issues**: `local-match-show.blade.php` omits `<x-footer />`, `<x-bottom-nav />`, and `<x-local-cricket-disclaimer />`; `grid-cols-2` on proposed date/time and `autoAwards` does not collapse on narrow screens.

---

## 7. Backend Documentation

- **Models & Relationships**: `LocalMatch`, `LocalMatchChangeRequest`, `LocalMatchScorer`, `LocalMatchStreamReport`, `LocalMatchEdit`, `LocalInning`, `LocalBall`, `LocalTeam`, `LocalTeamMember`, `LocalTeamInvite`, `LocalTournament`, `LocalTournamentJoinRequest`, `LocalTournamentAward`, `LocalUserRole`, `LocalCricketReport`, `TeamChallenge`, `TeamChallengeResponse`, `TeamChallengeSquad`.
- **Services**:
  - `LocalMatchService` (`app/Services/LocalMatchService.php`): `FIRST_PUBLIC_ID = 54120`, `createFromChallenge()`, `ensureTournamentMatchMetadata()`, `extractYouTubeVideoId()`, `autoAwards()` (stub), `notifyUsers()` (broken).
  - `LocalCricketNrrService` (`app/Services/LocalCricketNrrService.php`): `updateTeamNRR()` (unused anywhere in app).
  - `TeamChallengeService` (`app/Services/TeamChallengeService.php`): Challenge lifecycle, squad locking, expiry, reminders, `UserNotification` + `TeamChallengeNotificationMail`.
- **Policies**: `LocalMatchPolicy` (`editVenue`, `directCancelOrReschedule`, `requestRescheduleOrCancel`, `manageStreaming`, `updateManOfMatch`), `TeamChallengePolicy`.
- **Mail & Notifications**: `app/Notifications/` does not exist; uses `UserNotification` model. Mail classes: `TeamChallengeNotificationMail` (`ShouldQueue`), `TeamInvitationMail`, `TournamentJoinRequestMail` (plus unused `AddedToTeamMail`, `RemovedFromTeamMail`, `TeamJoinRequestAcceptedMail`).
- **Artisan Commands**: `local-matches:backfill {--dry-run}` (`BackfillLocalMatches`), `challenges:expire-and-remind` (`ExpireTeamChallengesCommand`).
- **Scheduler**: `routes/console.php:32` runs `challenges:expire-and-remind` every 15 minutes (`withoutOverlapping()`).
- **Redis**: Not used anywhere in local cricket.
- **Filament Resources**: `LocalCricketDashboard`, `LocalOrganiserResource`, `LocalCricketReportResource`, `LocalMatchResource`, `TeamChallengeResource`.

---

## 8. Database Schema

*(Detailed column-by-column inventory verified from `database/migrations/2026_12_13_*` through `2026_12_18_*`)*

| Table Name | Purpose | Key Columns & Types | Nullable | Unique / Indexes | Foreign Keys | Status Fields |
|---|---|---|---|---|---|---|
| `local_matches` | Core match record | `id`, `source_type` (`string(20)`), `source_id`, `public_id` (`uint`), `slug`, `tournament_id`, `team_a_id`, `team_b_id`, `overs`, `players_per_side`, `status`, `toss_status`, `toss_winner_team_id`, `toss_decision`, `scorer_id`, `starts_at`, `ended_at`, `man_of_match_user_id`, `streaming_url`, `streaming_video_id`, `streaming_consent`, `cancellation_reason` | Most except `id`, `match_type`, `players_per_side`, `status`, `toss_status`, `streaming_consent`, `is_edit_unlocked` | `UNIQUE(public_id)`, `UNIQUE(source_type, source_id)` | `users(id)`, `local_tournaments(id)`, `local_teams(id)` (`nullOnDelete`) | `status`: `venue_pending`, `scheduled`, `live`, `innings_break`, `completed`, `cancelled`; `toss_status`: `pending`, `completed` |
| `local_match_change_requests` | Reschedule/cancel requests | `id`, `local_match_id`, `type`, `proposed_date`, `proposed_time`, `reason`, `requested_by`, `status`, `reviewed_by`, `reviewed_at` | `proposed_date`, `proposed_time`, `reviewed_by`, `reviewed_at` | `INDEX(local_match_id, status)` | `local_matches(id)`, `users(id)` | `type`: `reschedule`, `cancel`; `status`: `pending`, `approved`, `rejected` |
| `local_match_scorers` | Scorer assignments | `id`, `local_match_id`, `user_id`, `scorer_role`, `is_active`, `last_seen_at` | `last_seen_at` | `UNIQUE(local_match_id, user_id)` | `local_matches(id)`, `users(id)` | `scorer_role`: `primary`, `backup` |
| `local_match_stream_reports` | Stream abuse reports | `id`, `local_match_id`, `reported_by`, `reason`, `status` | `reported_by` | PK + FK | `local_matches(id)`, `users(id)` | `status`: `open`, `resolved` |
| `local_match_edits` | Match edit audit log | `id`, `local_match_id`, `edited_by_user_id`, `edit_note`, `created_at` | `edit_note`, `created_at` | PK + FK | `local_matches(id)`, `users(id)` | None |
| `local_innings` | Innings summary | `id`, `local_match_id`, `innings_number`, `batting_team_id`, `bowling_team_id`, `total_runs`, `wickets`, `legal_balls`, `status` | None | `UNIQUE(local_match_id, innings_number)` | `local_matches(id)`, `local_teams(id)` | `status`: default `live` |
| `local_balls` | Ball-by-ball log | `id`, `local_match_id`, `innings_id`, `scored_by_user_id`, `ball_number`, `over_number`, `ball_in_over`, `striker_name`, `non_striker_name`, `bowler_name`, `runs`, `extras`, `extra_type`, `is_wicket`, `wicket_type`, `commentary` | `scored_by_user_id`, names, `extra_type`, `wicket_type`, `commentary` | `UNIQUE(local_match_id, innings_id, ball_number)` | `local_matches(id)`, `local_innings(id)`, `users(id)` | None |
| `team_challenges` | Direct & open challenges | `id`, `challenger_team_id`, `opponent_team_id`, `created_by_user_id`, `mode`, `status`, `match_date`, `start_time`, `overs`, `players_per_side`, `ground_choice`, `expires_at`, `challenger_squad_locked_at`, `opponent_squad_locked_at` | `opponent_team_id`, `overs`, `pitch_type`, `ground_*`, `expires_at`, etc. | `INDEX(challenger_team_id, status)`, `INDEX(mode, status, target_district)`, etc. | `local_teams(id)`, `users(id)` | `mode`: `direct`, `open`; `status`: `pending_captain_approval`, `pending`, `countered`, `open`, `accepted`, `declined`, `rejected_by_captain`, `cancelled`, `expired` |
| `team_challenge_responses` | Counters & open interests | `id`, `team_challenge_id`, `responding_team_id`, `responded_by_user_id`, `response_type`, `proposed_terms` (`json`), `contact_name`, `contact_number`, `status` | `proposed_terms`, `message` | `INDEX(team_challenge_id, response_type, status)` | `team_challenges(id)`, `local_teams(id)`, `users(id)` | `response_type`: `counter`, `interest`; `status`: `pending`, `accepted`, `selected`, `rejected`, `superseded`, `withdrawn`, `filled` |
| `team_challenge_squads` | Tentative & final squads | `id`, `team_challenge_id`, `local_team_id`, `local_team_member_id`, `selection_type`, `is_extra`, `selected_by_user_id`, `locked_at` | `locked_at` | `UNIQUE(team_challenge_id, local_team_id, local_team_member_id, selection_type)` | `team_challenges`, `local_teams`, `local_team_members`, `users` | `selection_type`: `tentative`, `final` |
| `local_teams` | Teams | `id`, `name`, `slug`, `team_token`, `city`, `state`, `captain_user_id`, `vice_captain_user_id`, `state_id`, `city_id` | All except `id`, `name` | `UNIQUE(slug)`, `UNIQUE(team_token)` | `users(id)`, `states(id)`, `cities(id)` | None |
| `local_team_members` | Team roster | `id`, `local_team_id`, `user_id`, `player_name`, `is_verified`, `role_in_team`, `playing_role`, `age`, `status` | `user_id`, `player_name`, `playing_role`, `age` | `UNIQUE(local_team_id, user_id)` | `local_teams(id)`, `users(id)` | `status`: default `active` |
| `local_tournaments` | Tournaments | `id`, `organizer_id`, `name`, `slug`, `category`, `ball_type`, `match_type`, `players_per_side`, `entry_deadline`, `status` | Location, `entry_deadline`, `max_overs`, etc. | `UNIQUE(slug)` | `users(id)`, `states(id)`, `cities(id)` | `status`: default `upcoming` |
| `local_tournament_teams` | Tournament teams & NRR | `id`, `local_tournament_id`, `local_team_id`, `selected_player_ids` (`json`), `matches_played`, `wins`, `losses`, `ties`, `no_results`, `points`, `net_run_rate`, `status` | `captain_user_id`, `selected_player_ids`, `rejection_reason` | `UNIQUE(local_tournament_id, local_team_id)` | `local_tournaments(id)`, `local_teams(id)`, `users(id)` | `status`: `draft`, `submitted`, `approved`, `rejected` |
| `local_tournament_join_requests` | Tournament entry requests | `id`, `local_tournament_id`, `local_team_id`, `user_id`, `captain_contact_number`, `selected_player_ids` (`json`), `status` | `rejection_reason`, `reviewed_at` | `UNIQUE(local_tournament_id, local_team_id)` | `local_tournaments`, `local_teams`, `users` | `status`: `pending`, `accepted`, `rejected` |

---

## 9. Status Lifecycle

- **Challenge Status**:
  - Direct (by member): `pending_captain_approval` -> (`rejected_by_captain` | `pending`) -> (`countered` <-> `countered`) -> (`accepted` | `declined` | `cancelled` | `expired`)
  - Open: `open` -> (`accepted` | `cancelled` | `expired`)
- **Tournament Status**: `upcoming` (default; no automated transitions in code)
- **Local Match Status**:
  - Challenge: `venue_pending` -> `scheduled` -> `live` -> `innings_break` -> `completed` (or `cancelled` before live)
  - Tournament/Standalone: `upcoming` -> `live` -> `completed`
- **Toss Status**: `pending` (default; no UI/action to transition to `completed`)
- **Reschedule / Cancel Request Status**: `pending` -> (`approved` | `rejected`)

---

## 10. Permission Matrix

| Action | Guest | Logged-in Player | Team Captain | Challenge Creator | Opponent Captain | Tournament Organiser | Scorer | Admin |
|---|---|---|---|---|---|---|---|---|
| Create challenge | Not Allowed | Allowed (needs captain approval) | Allowed | Allowed | Allowed | Allowed | Allowed | Allowed |
| Counter challenge | Not Allowed | Not Allowed | Allowed (opponent) | Not Allowed | Allowed | Not Allowed | Not Allowed | Not Allowed |
| Accept challenge | Not Allowed | Not Allowed | Allowed (opponent/creator) | Allowed | Allowed | Not Allowed | Not Allowed | Not Allowed |
| Edit venue | Not Allowed | Not Allowed | Not Allowed (unless creator) | Allowed (challenge) | Not Allowed | Allowed (tournament) | Not Allowed | Not Allowed |
| Edit date and time | Not Allowed | Not Allowed | Not Allowed (unless creator) | Allowed (challenge) | Not Allowed | Allowed (tournament) | Not Allowed | Not Allowed |
| Request reschedule | Not Allowed | Not Allowed | Allowed (match team) | Allowed | Allowed | Not Allowed | Not Allowed | Not Allowed |
| Approve reschedule | Not Allowed | Not Allowed | Not Allowed (unless creator) | Allowed (challenge) | Not Allowed | Allowed (tournament) | Not Allowed | Not Allowed |
| Request cancel | Not Allowed | Not Allowed | Allowed (match team) | Allowed | Allowed | Not Allowed | Not Allowed | Not Allowed |
| Directly cancel | Not Allowed | Not Allowed | Not Allowed (unless creator) | Allowed (challenge) | Not Allowed | Allowed (tournament) | Not Allowed | Allowed (Filament) |
| Add/replace/remove stream | Not Allowed | Not Allowed | Not Allowed | Allowed | Not Allowed | Allowed | Allowed | Remove only |
| Update toss | Not Implemented | Not Implemented | Not Implemented | Not Implemented | Not Implemented | Not Implemented | Not Implemented | Not Implemented |
| Update Man of the Match | Not Allowed | Not Allowed | Not Allowed | Allowed | Not Allowed | Allowed | Not Allowed | Not Allowed |
| Assign scorer | Not Allowed | Not Allowed | Not Allowed | Not Implemented | Not Implemented | Allowed (fixture create) | Not Allowed | Not Allowed |
| View public match page | Allowed | Allowed | Allowed | Allowed | Allowed | Allowed | Allowed | Allowed |
| View contact details | Not Allowed | Not Allowed | Allowed (after counter/accept) | Allowed | Allowed (after counter/accept) | Allowed (tournament) | Not Allowed | Allowed |
| Admin remove stream | Not Allowed | Not Allowed | Not Allowed | Not Allowed | Not Allowed | Not Allowed | Not Allowed | Allowed (Filament) |

---

## 11. Notification Matrix

| Event | Recipient | Mail Sent | In-App Notification | Dashboard Card/Badge | Trigger | Status |
|---|---|---|---|---|---|---|
| Match created (from challenge) | Both captains/creators | Yes (`TeamChallengeNotificationMail`) | Yes (`UserNotification`) | Yes (`venuePendingCreatorMatches`) | `TeamChallengeService::notifyAcceptance()` | Done |
| Venue scheduled / updated | Match stakeholders | Broken (`TypeError`) | Broken (`message` vs `body`) | Yes | `LocalMatchShow::saveVenue()` -> `LocalMatchService::notifyUsers()` | Broken |
| Reschedule requested | Creator / Organiser | No | No | Yes (`pendingChangeRequests`) | `LocalMatchShow::submitChangeRequest()` | Partial |
| Reschedule approved | Requester & stakeholders | Broken (`TypeError`) | Broken (`message` vs `body`) | Yes | `LocalCricketDashboard::approveChangeRequest()` | Broken |
| Reschedule rejected | Requester | No | No | No | `LocalCricketDashboard::rejectChangeRequest()` | Partial |
| Cancel requested | Creator / Organiser | No | No | Yes (`pendingChangeRequests`) | `LocalMatchShow::submitChangeRequest()` | Partial |
| Match cancelled (direct) | Match stakeholders | Broken (`TypeError`) | Broken (`message` vs `body`) | No | `LocalMatchShow::directCancel()` | Broken |
| Streaming added/replaced | Match captains | Broken (`TypeError`) | Broken (`message` vs `body`) | No | `LocalMatchShow::saveStreamingLink()` | Broken |
| Toss updated | - | - | - | - | - | Not Started |
| MoM updated | - | - | - | - | - | Not Started |

---

## 12. Public Match ID and URL

- **Public ID Starting Point**: `LocalMatchService::FIRST_PUBLIC_ID = 54120` (`app/Services/LocalMatchService.php:22`).
- **ID Generation & Race Safety**: `generatePublicId()` increments `max(public_id)` inside `DB::transaction()` with `lockForUpdate()` and a 5-attempt retry loop on `UniqueConstraintViolationException` (`UNIQUE(public_id)`).
- **Backfill Command**: `php artisan local-matches:backfill {--dry-run}` (`BackfillLocalMatches.php`).
- **Canonical URL**: `/local-match/{slugAndId}/{state}/{city}` (`local-match.public`).
- **Redirect**: `LocalMatchShow::mount()` redirects if `$slugAndId`, `$state`, or `$city` differs from `canonicalUrl()`. *Gap:* Legacy `/local-cricket/match/{id}` does not redirect to canonical URL.
- **SEO**: `->title($title)` is set, but `local-match-show.blade.php` pushes a duplicate `<meta name="description">` and `<link rel="canonical">` alongside `layouts/app.blade.php`.

---

## 13. Local Match Page Feature Audit

- **Header (Team A vs Team B, Overs, Players/side, Challenge label)**: Done.
- **Tournament name, round & group**: Partial (Tournament name shown; `round` and `group` do not exist in schema/UI; `players_per_side` not copied in `createFixture()`).
- **Black score box (Venue pending, Scheduled + countdown, Cancelled)**: Done. Live/Innings Break/Completed states: Not Started.
- **Share & WhatsApp**: Done.
- **Scorecard tab**: Partial (hardcoded `"Match not started yet."`).
- **Squads tab**: Partial (Challenge squad ignores `selection_type='final'` & `is_extra=false`; Tournament `selected_player_ids` ignored; initials avatar works, but `User::$avatar` not checked; age privacy columns missing on `User`; C/WK badges work).
- **Match Info, Venue, Match Staff**: Done (except `autoAwards()` is a stub).
- **Points Table tab**: Broken (pivot columns not loaded in `LocalTournament::teams()`, mismatched column names `played/won/lost/nrr`).

---

## 14. Venue, Reschedule and Cancel Audit

- **Permissions**: Creator (challenge) & Organiser (tournament) enforced via `LocalMatchPolicy::editVenue()`; opponent captain blocked. *Gap:* `editVenue()` does not block `live`/`completed`/`cancelled` matches.
- **Dashboard top priority card**: Done (`venuePendingCreatorMatches` -> `?setup=venue`).
- **Venue form & State/City reuse**: Done. *Gap:* Past date check only runs when `venue_pending`.
- **Reschedule/Cancel requests**: One pending request enforced; blocked after live/completed. *Gap:* Pending request invisible on `LocalMatchShow`; reject does not notify.

---

## 15. Streaming and YouTube Compliance Audit

- **1 active link, Replace overwrites, Creator/Organiser/Scorer permission, YouTube-only validation, Video ID extraction (`youtu.be`, `watch`, `live`, `embed`), Consent checkbox & storage, Click-to-load `youtube-nocookie`, No autoplay, No ad/overlay, Channel credit, Disclaimer, Report Stream, Admin removal**: Done.
- **Gaps**: `/shorts/{id}` not supported; `removeStreamingLink()` doesn't reset `streaming_consent`; `reportStream()` allows unauthenticated guests without rate-limiting; `@error('stream_report_reason')` missing.

---

## 16. Awards and Points Table Audit

- **MoM**: Permission checked via `LocalMatchPolicy::updateManOfMatch()`, restricted to Team A/B registered users. *Gaps:* Excludes unverified `LocalTeamMember`s; no match status restriction.
- **Most Runs / Most Wickets**: `LocalMatchService::autoAwards()` is a stub returning `null`.
- **Points Table & NRR**: `LocalCricketNrrService::updateTeamNRR()` is implemented and unit-tested, but **never called** on match completion.

---

## 17. Scorer Phase Readiness

- **Ready**: `local_matches.scorer_id`, `local_match_scorers` (`primary`/`backup`, `is_active`, `last_seen_at`), `local_innings`, `local_balls`, `local_match_edits`, `LocalMatchScore` 1st-innings MVP.
- **Missing**: Toss update, 2nd innings / Super Over, player-linked batting/bowling scorecard tables, over/wicket limit enforcement, extras (bye/leg-bye), NRR/points trigger, `LocalMatchShow` live score integration.
- **Product Owner Decisions Needed**:
  1. Should `local_matches` status for tournament/standalone matches be unified to `scheduled` (instead of `upcoming`)?
  2. Can unverified/name-only players be selected as Man of the Match?
  3. Should `LocalMatchScore` require squad-linked players or allow free-text names for unverified players?

---

## 18. Tests

| Test File | Area | Result (17 Dec 2026) |
|---|---|---|
| `tests/Feature/LocalMatchTest.php` | Public ID 54120, canonical URL, venue, permissions, squads, streaming, reschedule/cancel | PASS (7/7) |
| `tests/Feature/LocalTeamShowTest.php` | Captain adding 15 players including unverified | PASS (1/1) |
| `tests/Feature/TeamChallengeTest.php` | Direct/open challenges, counter, privacy, expiry, squad lock | PASS (16/16) |
| `tests/Feature/TournamentSquadSelectionTest.php` | 7v7 / 11v11 squad selection & locking | PASS (5/5) |
| `tests/Unit/LocalCricketNrrServiceTest.php` | NRR calculation, all-out, chase, no-result | PASS (4/4) |
| **Total** | **5 files** | **33 passed (162 assertions)** |

**Missing Test Coverage**: `LocalMatchScore`, `LocalCricketDashboard` change-request approve/reject, `LocalMatchService::notifyUsers()`, `LocalMatchShow` Points Table tab, `LocalTournamentShow::createFixture()`.

---

## 19. Known Bugs, Risks and Technical Debt

1. **`LocalMatchService::notifyUsers()`** (`app/Services/LocalMatchService.php:229-251`): Wrong `UserNotification` fields (`message`/`data` vs `body`) and `TypeError` in `TeamChallengeNotificationMail`.
2. **Points Table Tab** (`local-match-show.blade.php:508-512` & `LocalTournament::teams()`): Unloaded pivot + wrong column names.
3. **`LocalMatch::canonicalUrl()`** (`app/Models/LocalMatch.php:251`): Wrong fallback route name `local-cricket.match.show`.
4. **Permission Gaps**: `LocalTeamShow::sendEmailInvite()` (no captain check), `LocalTournamentShow::submitJoinRequest()` (no team ownership check), `LocalMatchScore::completeMatch()` (no `is_active` check), missing `isLocalBlocked()` checks.
5. **Status Mismatch**: Tournament/standalone matches use `upcoming` while challenge matches use `venue_pending`/`scheduled`.
6. **Hardcoded Values**: `'pksaini67@gmail.com'` in `LocalCricketLanding.php:53`, Hinglish strings in `LocalMatchScore.php:205`.

---

## 20. Master Feature Status Table

*(See accompanying `CricWire_Local_Cricket_Feature_Status_Tracker.csv` for the full 11-column tracker with Priority, Dependencies, and Next Steps.)*

---

## 21. Pending Roadmap

### A. Confirmed Pending Work
1. **Fix `LocalMatchService::notifyUsers()`** (P0) — Use `body` on `UserNotification` and create a dedicated `LocalMatchNotificationMail`.
2. **Fix Points Table Tab & Wire `LocalCricketNrrService`** (P0) — Add NRR/standings columns to `LocalTournament::teams()->withPivot(...)`, fix Blade column names, call `updateTeamNRR()` on match completion.
3. **Fix `LocalMatch::canonicalUrl()` fallback route** (P0) — Change `local-cricket.match.show` to `local-cricket.matches.show`.
4. **Fix Permission Gaps** (P0) — Gate `sendEmailInvite()`, `submitJoinRequest()`, `completeMatch()`, and add `isLocalBlocked()` checks.
5. **Implement Toss Update & Multi-Innings Scorer** (P1) — Add toss UI/action, 2nd innings, over/wicket limits, and player-linked scorecard.
6. **Connect `LocalMatchShow` to Live `LocalInning`/`LocalBall`** (P1) — Replace hardcoded `"Match not started yet."` and black score box `@else` fallback.

### B. Suggested Next Work (Suggestions)
- Add `round` and `group` columns to `local_matches` for tournament fixtures.
- Unify `upcoming` vs `scheduled` status across tournament and challenge matches.
- Add automated tests for `LocalMatchScore` and `LocalCricketDashboard` change requests.

---

## 22. Open Questions for Product Owner
1. Should tournament and standalone matches use `scheduled` instead of `upcoming`?
2. Should unverified/name-only players be selectable for Man of the Match?
3. Should `LocalMatchScore` enforce squad-linked players or allow free-text names?

---

## 23. Appendix
- **Branch / Commit**: `main` @ `d8d25dc`
- **Routes**: 24 local cricket/match routes in `routes/web.php`
- **Commands**: `local-matches:backfill`, `challenges:expire-and-remind`
- **Env Keys (`.env.example`)**: `MAIL_MAILER`, `MAIL_SCHEME`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`, `QUEUE_CONNECTION`, `CACHE_STORE`, `REDIS_CLIENT`, `REDIS_HOST`, `REDIS_PASSWORD`, `REDIS_PORT`.
