<?php

namespace App\Livewire\Pages;

use App\Models\LocalCricketReport;
use App\Models\LocalTournament;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Report Organiser or Fraud — CricWire Local Cricket')]
class LocalCricketReportPage extends Component
{
    public ?int $tournament_id = null;
    public ?int $reported_user_id = null;
    public string $reason = 'asking_for_fees';
    public string $details = '';
    public string $contact_info = '';
    public bool $submitted = false;

    public ?LocalTournament $tournament = null;
    public ?User $reportedUser = null;

    public function mount(): void
    {
        $this->tournament_id = request()->integer('tournament_id') ?: null;
        $this->reported_user_id = request()->integer('reported_user_id') ?: null;

        if ($this->tournament_id) {
            $this->tournament = LocalTournament::with('organizer')->find($this->tournament_id);
            if ($this->tournament && !$this->reported_user_id) {
                $this->reported_user_id = $this->tournament->organizer_user_id;
            }
        }

        if ($this->reported_user_id) {
            $this->reportedUser = User::find($this->reported_user_id);
        }
    }

    public function submit(): void
    {
        $this->validate([
            'reason' => ['required', 'in:asking_for_fees,fake_tournament,fraud_organiser,wrong_info,other'],
            'details' => ['required', 'string', 'min:10', 'max:2000'],
            'contact_info' => ['nullable', 'string', 'max:120'],
        ]);

        LocalCricketReport::create([
            'reporter_user_id' => Auth::id(),
            'reported_user_id' => $this->reported_user_id,
            'local_tournament_id' => $this->tournament_id,
            'reason' => $this->reason,
            'details' => trim($this->details),
            'contact_info' => trim($this->contact_info) ?: null,
            'status' => 'pending',
        ]);

        $this->submitted = true;
        $this->reset(['details', 'contact_info']);
    }

    public function render()
    {
        return view('livewire.pages.local-cricket-report-page', [
            'reasons' => LocalCricketReport::REASONS,
        ]);
    }
}
