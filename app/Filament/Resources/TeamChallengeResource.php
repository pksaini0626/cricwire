<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TeamChallengeResource\Pages;
use App\Models\TeamChallenge;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class TeamChallengeResource extends Resource
{
    protected static ?string $model = TeamChallenge::class;

    protected static ?string $navigationIcon = 'heroicon-o-shield-check';
    protected static ?string $navigationGroup = 'Local Cricket';
    protected static ?string $navigationLabel = 'Team Challenges';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('mode')->disabled(),
            Forms\Components\TextInput::make('status')->disabled(),
            Forms\Components\TextInput::make('target_state')->disabled(),
            Forms\Components\TextInput::make('target_district')->disabled(),
            Forms\Components\DatePicker::make('match_date')->disabled(),
            Forms\Components\TextInput::make('start_time')->disabled(),
            Forms\Components\TextInput::make('challenger_contact_name')->disabled(),
            Forms\Components\TextInput::make('challenger_contact_number')->disabled(),
            Forms\Components\TextInput::make('opponent_contact_name')->disabled(),
            Forms\Components\TextInput::make('opponent_contact_number')->disabled(),
            Forms\Components\Textarea::make('cancellation_reason')->disabled(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->sortable(),
                Tables\Columns\TextColumn::make('challengerTeam.name')->label('Challenger')->searchable(),
                Tables\Columns\TextColumn::make('opponentTeam.name')->label('Opponent')->placeholder('Open Challenge')->searchable(),
                Tables\Columns\BadgeColumn::make('mode'),
                Tables\Columns\BadgeColumn::make('status'),
                Tables\Columns\TextColumn::make('target_district')->label('District')->searchable(),
                Tables\Columns\TextColumn::make('match_date')->date()->sortable(),
                Tables\Columns\TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options([
                    TeamChallenge::STATUS_PENDING_CAPTAIN_APPROVAL => 'Pending Captain Approval',
                    TeamChallenge::STATUS_PENDING => 'Pending',
                    TeamChallenge::STATUS_COUNTERED => 'Countered',
                    TeamChallenge::STATUS_OPEN => 'Open',
                    TeamChallenge::STATUS_ACCEPTED => 'Accepted',
                    TeamChallenge::STATUS_DECLINED => 'Declined',
                    TeamChallenge::STATUS_CANCELLED => 'Cancelled',
                    TeamChallenge::STATUS_EXPIRED => 'Expired',
                ]),
                Tables\Filters\SelectFilter::make('mode')->options([
                    TeamChallenge::MODE_DIRECT => 'Direct',
                    TeamChallenge::MODE_OPEN => 'Open',
                ]),
                Tables\Filters\Filter::make('target_district')
                    ->form([
                        Forms\Components\TextInput::make('district')->label('District / City'),
                    ])
                    ->query(fn ($query, array $data) => $query->when($data['district'] ?? null, fn ($q, $d) => $q->where('target_district', 'like', "%{$d}%"))),
                Tables\Filters\Filter::make('match_date')
                    ->form([
                        Forms\Components\DatePicker::make('date')->label('Match Date'),
                    ])
                    ->query(fn ($query, array $data) => $query->when($data['date'] ?? null, fn ($q, $d) => $q->whereDate('match_date', $d))),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\Action::make('expire')
                    ->label('Expire')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (TeamChallenge $record) => in_array($record->status, TeamChallenge::ACTIVE_STATUSES, true))
                    ->action(fn (TeamChallenge $record) => $record->update([
                        'status' => TeamChallenge::STATUS_EXPIRED,
                    ])),
                Tables\Actions\Action::make('cancel')
                    ->label('Cancel')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (TeamChallenge $record) => in_array($record->status, TeamChallenge::ACTIVE_STATUSES, true))
                    ->action(fn (TeamChallenge $record) => $record->update([
                        'status' => TeamChallenge::STATUS_CANCELLED,
                        'cancellation_reason' => 'Cancelled by Admin',
                        'cancelled_at' => now(),
                    ])),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTeamChallenges::route('/'),
            'view' => Pages\ViewTeamChallenge::route('/{record}'),
        ];
    }
}
