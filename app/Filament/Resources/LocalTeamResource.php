<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LocalTeamResource\Pages\ListLocalTeams;
use App\Models\LocalTeam;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LocalTeamResource extends Resource
{
    protected static ?string $model = LocalTeam::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationGroup = 'Local Cricket';

    protected static ?string $navigationLabel = 'All Teams';

    protected static ?string $modelLabel = 'Team';

    protected static ?string $pluralModelLabel = 'All Teams';

    protected static ?int $navigationSort = 3;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['admin', 'creator', 'stateRecord', 'cityRecord'])
            ->withCount('members');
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
                    ->label('Team Name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('admin.name')
                    ->label('Admin')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function (Builder $q) use ($search) {
                            $q->whereHas('admin', fn (Builder $aq) => $aq->where('name', 'like', "%{$search}%"))
                                ->orWhereHas('creator', fn (Builder $cq) => $cq->where('name', 'like', "%{$search}%"));
                        });
                    })
                    ->getStateUsing(fn (LocalTeam $record) => $record->admin?->name ?? $record->creator?->name ?? '—')
                    ->sortable(),
                Tables\Columns\TextColumn::make('members_count')
                    ->label('Squad')
                    ->sortable()
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('location')
                    ->label('State / City')
                    ->getStateUsing(function (LocalTeam $record): string {
                        $state = $record->stateRecord?->name ?? $record->state ?? '';
                        $city = $record->cityRecord?->name ?? $record->city ?? '';

                        return trim($state . ($state && $city ? ' / ' : '') . $city) ?: '—';
                    })
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function (Builder $q) use ($search) {
                            $q->where('state', 'like', "%{$search}%")
                                ->orWhere('city', 'like', "%{$search}%")
                                ->orWhereHas('stateRecord', fn (Builder $sq) => $sq->where('name', 'like', "%{$search}%"))
                                ->orWhereHas('cityRecord', fn (Builder $cq) => $cq->where('name', 'like', "%{$search}%"));
                        });
                    }),
                Tables\Columns\TextColumn::make('matches_played')
                    ->label('Played Matches')
                    ->sortable()
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Created At')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_blocked')
                    ->label('Status')
                    ->boolean()
                    ->trueIcon('heroicon-o-no-symbol')
                    ->falseIcon('heroicon-o-check-circle')
                    ->trueColor('danger')
                    ->falseColor('success')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_blocked')
                    ->label('Blocked Status')
                    ->trueLabel('Blocked Only')
                    ->falseLabel('Active Only'),
                Tables\Filters\SelectFilter::make('state')
                    ->label('State')
                    ->options(fn () => LocalTeam::whereNotNull('state')
                        ->where('state', '!=', '')
                        ->distinct()
                        ->orderBy('state')
                        ->pluck('state', 'state')
                        ->toArray())
                    ->searchable(),
                Tables\Filters\SelectFilter::make('city')
                    ->label('City / District')
                    ->options(fn () => LocalTeam::whereNotNull('city')
                        ->where('city', '!=', '')
                        ->distinct()
                        ->orderBy('city')
                        ->pluck('city', 'city')
                        ->toArray())
                    ->searchable(),
            ])
            ->actions([
                Tables\Actions\Action::make('view')
                    ->label('View')
                    ->icon('heroicon-o-eye')
                    ->color('info')
                    ->url(fn (LocalTeam $record) => $record->slug ? route('local-cricket.teams.show', $record->slug) : null)
                    ->openUrlInNewTab()
                    ->visible(fn (LocalTeam $record) => ! empty($record->slug)),
                Tables\Actions\Action::make('block')
                    ->label('Block')
                    ->icon('heroicon-o-no-symbol')
                    ->color('warning')
                    ->visible(fn (LocalTeam $record) => ! $record->isBlocked())
                    ->form([
                        Forms\Components\Textarea::make('blocked_reason')
                            ->label('Reason for Blocking')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Enter reason for blocking this team...'),
                    ])
                    ->action(function (LocalTeam $record, array $data): void {
                        $record->update([
                            'is_blocked' => true,
                            'blocked_reason' => $data['blocked_reason'],
                            'blocked_at' => now(),
                            'blocked_by' => auth()->id(),
                        ]);

                        Notification::make()
                            ->title('Team Blocked')
                            ->success()
                            ->send();
                    }),
                Tables\Actions\Action::make('unblock')
                    ->label('Unblock')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (LocalTeam $record) => $record->isBlocked())
                    ->requiresConfirmation()
                    ->action(function (LocalTeam $record): void {
                        $record->update([
                            'is_blocked' => false,
                            'blocked_reason' => null,
                            'blocked_at' => null,
                            'blocked_by' => null,
                        ]);

                        Notification::make()
                            ->title('Team Unblocked')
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
            'index' => ListLocalTeams::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
