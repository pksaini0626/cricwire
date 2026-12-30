<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LocalOrganiserResource\Pages\ListLocalOrganisers;
use App\Models\LocalTournament;
use App\Models\User;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LocalOrganiserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-shield-exclamation';

    protected static ?string $navigationGroup = 'Local Cricket';

    protected static ?string $navigationLabel = 'Organisers / Creators';

    protected static ?string $modelLabel = 'Local Organiser / Creator';

    protected static ?string $pluralModelLabel = 'Local Organisers / Creators';

    protected static ?int $navigationSort = 2;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereHas('localUserRoles', function (Builder $q) {
                $q->whereIn('role', ['organizer', 'creator', 'scorer']);
            })
            ->with(['localUserRoles', 'organizerProfile'])
            ->withCount(['localTournaments']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('captain_username')
                    ->label('Username')
                    ->searchable()
                    ->formatStateUsing(fn (?string $state) => $state ? '@' . $state : '—'),
                Tables\Columns\TextColumn::make('email')
                    ->label('Email ID')
                    ->searchable(),
                Tables\Columns\TextColumn::make('contact_number')
                    ->label('Contact Number')
                    ->getStateUsing(fn (User $record) => $record->organizerProfile?->contact_number ?: ($record->phone ?: '—')),
                Tables\Columns\TextColumn::make('whatsapp_number')
                    ->label('WhatsApp')
                    ->getStateUsing(fn (User $record) => $record->organizerProfile?->whatsapp_number ?: '—')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('localUserRoles.role')
                    ->label('Roles')
                    ->badge()
                    ->color('info'),
                Tables\Columns\TextColumn::make('location')
                    ->label('State / City')
                    ->getStateUsing(fn (User $record) => trim(($record->city ?? '') . ', ' . ($record->state ?? ''), ', ') ?: '—'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Registered Date')
                    ->dateTime('d M Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('local_tournaments_count')
                    ->label('Organized Tournaments')
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_local_blocked')
                    ->label('Blocked')
                    ->boolean()
                    ->trueIcon('heroicon-o-no-symbol')
                    ->falseIcon('heroicon-o-check-circle')
                    ->trueColor('danger')
                    ->falseColor('success'),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_local_blocked')
                    ->label('Blocked Status')
                    ->trueLabel('Blocked Only')
                    ->falseLabel('Active Only'),
                Tables\Filters\Filter::make('organisers')
                    ->label('Organisers')
                    ->query(fn (Builder $query) => $query->whereHas('localUserRoles', fn (Builder $q) => $q->where('role', 'organizer'))),
                Tables\Filters\Filter::make('creators')
                    ->label('Creators')
                    ->query(fn (Builder $query) => $query->whereHas('localUserRoles', fn (Builder $q) => $q->where('role', 'creator'))),
                Tables\Filters\SelectFilter::make('state')
                    ->options(fn () => User::whereNotNull('state')->where('state', '!=', '')->distinct()->pluck('state', 'state')->toArray()),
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
                    ->color('danger')
                    ->visible(fn (User $record) => !$record->isLocalBlocked())
                    ->form([
                        Forms\Components\Textarea::make('local_blocked_reason')
                            ->label('Reason for Blocking')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('e.g. Asking for entry/platform fees in CricWire name'),
                        Forms\Components\Toggle::make('cancel_tournaments')
                            ->label('Cancel upcoming tournaments by this organiser')
                            ->default(true),
                    ])
                    ->action(function (User $record, array $data): void {
                        $record->update([
                            'is_local_blocked' => true,
                            'local_blocked_reason' => $data['local_blocked_reason'],
                            'local_blocked_at' => now(),
                            'local_blocked_by' => auth()->id(),
                        ]);

                        if (!empty($data['cancel_tournaments'])) {
                            LocalTournament::where('organizer_id', $record->id)
                                ->where('status', 'upcoming')
                                ->update(['status' => 'cancelled']);
                        }

                        Notification::make()
                            ->title('Organiser / Creator Blocked')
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
                            ->title('Organiser / Creator Unblocked')
                            ->success()
                            ->send();
                    }),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLocalOrganisers::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
