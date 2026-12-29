<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LocalPlayerResource\Pages\ListLocalPlayers;
use App\Models\City;
use App\Models\State;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class LocalPlayerResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationGroup = 'Local Cricket';

    protected static ?string $navigationLabel = 'All Players';

    protected static ?string $modelLabel = 'Player';

    protected static ?string $pluralModelLabel = 'All Players';

    protected static ?int $navigationSort = 4;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where(function (Builder $q) {
                $q->whereHas('localTeamMembers')
                    ->orWhere(function (Builder $cq) {
                        $cq->whereNotNull('captain_username')
                            ->where('captain_username', '!=', '');
                    })
                    ->orWhere('is_shadow', true);
            })
            ->withCount('localTeamMembers');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->paginated([10, 25, 50, 100])
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('ID')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Player Name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('captain_username')
                    ->label('Username')
                    ->searchable()
                    ->sortable()
                    ->formatStateUsing(fn (?string $state) => $state ? '@' . $state : '—'),
                Tables\Columns\TextColumn::make('email')
                    ->label('Email')
                    ->searchable(),
                Tables\Columns\TextColumn::make('local_team_members_count')
                    ->label('Teams')
                    ->sortable()
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('location')
                    ->label('State / City')
                    ->getStateUsing(function (User $record): string {
                        $state = $record->state ?? '';
                        $city = $record->city ?? '';

                        return trim($state . ($state && $city ? ' / ' : '') . $city) ?: '—';
                    })
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function (Builder $q) use ($search) {
                            $q->where('state', 'like', "%{$search}%")
                                ->orWhere('city', 'like', "%{$search}%");
                        });
                    }),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Joined At')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_local_blocked')
                    ->label('Status')
                    ->boolean()
                    ->trueIcon('heroicon-o-no-symbol')
                    ->falseIcon('heroicon-o-check-circle')
                    ->trueColor('danger')
                    ->falseColor('success')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_shadow')
                    ->label('Shadow Listing')
                    ->trueLabel('Shadow Only')
                    ->falseLabel('Genuine Only'),
                Tables\Filters\TernaryFilter::make('is_local_blocked')
                    ->label('Blocked Status')
                    ->trueLabel('Blocked Only')
                    ->falseLabel('Active Only'),
                Tables\Filters\SelectFilter::make('state')
                    ->label('State')
                    ->options(fn () => User::whereNotNull('state')
                        ->where('state', '!=', '')
                        ->distinct()
                        ->orderBy('state')
                        ->pluck('state', 'state')
                        ->toArray())
                    ->searchable(),
                Tables\Filters\SelectFilter::make('city')
                    ->label('City / District')
                    ->options(fn () => User::whereNotNull('city')
                        ->where('city', '!=', '')
                        ->distinct()
                        ->orderBy('city')
                        ->pluck('city', 'city')
                        ->toArray())
                    ->searchable(),
            ])
            ->headerActions([
                Tables\Actions\Action::make('create_shadow_player')
                    ->label('Create New Player')
                    ->icon('heroicon-o-user-plus')
                    ->color('primary')
                    ->modalHeading('Create New Player')
                    ->modalSubmitActionLabel('Add Now')
                    ->form([
                        Forms\Components\TextInput::make('name')
                            ->label('Player Name')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('captain_username')
                            ->label('Username')
                            ->placeholder('Optional — auto-generated if blank')
                            ->nullable()
                            ->maxLength(50),
                        Forms\Components\TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->nullable()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('phone')
                            ->label('Phone')
                            ->tel()
                            ->nullable()
                            ->maxLength(20),
                        Forms\Components\TextInput::make('age')
                            ->label('Age')
                            ->numeric()
                            ->minValue(5)
                            ->maxValue(100)
                            ->nullable(),
                        Forms\Components\Select::make('state')
                            ->label('Select State')
                            ->options(fn () => State::cachedAll()->pluck('name', 'name')->toArray())
                            ->searchable()
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('city', null))
                            ->required(),
                        Forms\Components\Select::make('city')
                            ->label('District')
                            ->options(function (Get $get): array {
                                $stateName = (string) ($get('state') ?? '');
                                if ($stateName === '') {
                                    return [];
                                }
                                $stateModel = State::cachedAll()->firstWhere('name', $stateName);

                                return $stateModel
                                    ? City::cachedForState($stateModel->id)->pluck('name', 'name')->toArray()
                                    : [];
                            })
                            ->searchable()
                            ->required(),
                        Forms\Components\Select::make('playing_role')
                            ->label('Playing Role')
                            ->options([
                                'batsman' => 'Batsman',
                                'bowler' => 'Bowler',
                                'all_rounder' => 'All-Rounder',
                                'wicket_keeper' => 'Wicket Keeper',
                            ])
                            ->default('all_rounder'),
                    ])
                    ->action(function (array $data, Tables\Actions\Action $action, $livewire): void {
                        $inputUsername = trim(ltrim((string) ($data['captain_username'] ?? ''), '@'));
                        $baseUsername = Str::slug($inputUsername !== '' ? $inputUsername : $data['name'], '');
                        if ($baseUsername === '') {
                            $baseUsername = 'player';
                        }
                        $username = $inputUsername !== '' ? $baseUsername : $baseUsername . rand(100, 9999);
                        while (User::where('captain_username', $username)->exists()) {
                            $username = $baseUsername . rand(1000, 99999);
                        }

                        $email = ! empty($data['email']) ? trim($data['email']) : null;
                        if ($email === null || User::where('email', $email)->exists()) {
                            $email = $username . '.' . Str::lower(Str::random(4)) . '@cricwire.local';
                        }

                        User::create([
                            'name' => trim($data['name']),
                            'email' => $email,
                            'phone' => ! empty($data['phone']) ? trim($data['phone']) : null,
                            'password' => Hash::make(Str::random(24)),
                            'captain_username' => $username,
                            'age' => isset($data['age']) && $data['age'] !== '' ? (int) $data['age'] : null,
                            'state' => $data['state'] ?? null,
                            'city' => $data['city'] ?? null,
                            'hide_district' => false,
                            'playing_role' => $data['playing_role'] ?? 'all_rounder',
                            'is_local_blocked' => false,
                            'is_shadow' => true,
                        ]);

                        Notification::make()
                            ->title('Added')
                            ->success()
                            ->send();

                        if (isset($livewire->mountedTableActionsData[0])) {
                            $livewire->mountedTableActionsData[0]['name'] = '';
                            $livewire->mountedTableActionsData[0]['captain_username'] = '';
                        }

                        $action->halt();
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('view')
                    ->label('View')
                    ->icon('heroicon-o-eye')
                    ->color('info')
                    ->url(fn (User $record) => UserResource::getUrl('view', ['record' => $record])),
                Tables\Actions\Action::make('block')
                    ->label('Block')
                    ->icon('heroicon-o-no-symbol')
                    ->color('warning')
                    ->visible(fn (User $record) => ! $record->isLocalBlocked())
                    ->form([
                        Forms\Components\Textarea::make('local_blocked_reason')
                            ->label('Reason for Blocking')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Enter reason for blocking this player...'),
                    ])
                    ->action(function (User $record, array $data): void {
                        $record->update([
                            'is_local_blocked' => true,
                            'local_blocked_reason' => $data['local_blocked_reason'],
                            'local_blocked_at' => now(),
                            'local_blocked_by' => auth()->id(),
                        ]);

                        Notification::make()
                            ->title('Player Blocked')
                            ->success()
                            ->send();
                    }),
                Tables\Actions\Action::make('unblock')
                    ->label('Unblock')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (User $record) => $record->isLocalBlocked())
                    ->requiresConfirmation()
                    ->action(function (User $record): void {
                        $record->update([
                            'is_local_blocked' => false,
                            'local_blocked_reason' => null,
                            'local_blocked_at' => null,
                            'local_blocked_by' => null,
                        ]);

                        Notification::make()
                            ->title('Player Unblocked')
                            ->success()
                            ->send();
                    }),
                Tables\Actions\DeleteAction::make()
                    ->label('Delete')
                    ->requiresConfirmation(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLocalPlayers::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
