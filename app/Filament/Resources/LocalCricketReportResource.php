<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LocalCricketReportResource\Pages\ListLocalCricketReports;
use App\Models\LocalCricketReport;
use App\Models\LocalTournament;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class LocalCricketReportResource extends Resource
{
    protected static ?string $model = LocalCricketReport::class;

    protected static ?string $navigationIcon = 'heroicon-o-flag';

    protected static ?string $navigationGroup = 'Local Cricket';

    protected static ?string $navigationLabel = 'Fraud Reports';

    protected static ?string $modelLabel = 'Fraud Report';

    protected static ?string $pluralModelLabel = 'Fraud Reports';

    protected static ?int $navigationSort = 3;

    public static function getNavigationBadge(): ?string
    {
        $count = LocalCricketReport::where('status', 'pending')->count();
        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('reporter.name')
                    ->label('Reporter')
                    ->default('Anonymous')
                    ->searchable(),
                Tables\Columns\TextColumn::make('reportedUser.name')
                    ->label('Reported Organiser')
                    ->default('—')
                    ->searchable(),
                Tables\Columns\TextColumn::make('tournament.name')
                    ->label('Tournament')
                    ->default('—')
                    ->limit(30),
                Tables\Columns\TextColumn::make('reason')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => LocalCricketReport::REASONS[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        'asking_for_fees', 'fraud_organiser' => 'danger',
                        'fake_tournament' => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('details')
                    ->limit(50)
                    ->tooltip(fn (LocalCricketReport $record) => $record->details),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => LocalCricketReport::STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        'pending' => 'warning',
                        'reviewed' => 'info',
                        'action_taken' => 'danger',
                        'dismissed' => 'gray',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options(LocalCricketReport::STATUSES),
                Tables\Filters\SelectFilter::make('reason')
                    ->options(LocalCricketReport::REASONS),
            ])
            ->actions([
                Tables\Actions\Action::make('mark_reviewed')
                    ->label('Mark Reviewed')
                    ->icon('heroicon-o-eye')
                    ->color('info')
                    ->visible(fn (LocalCricketReport $record) => $record->status === 'pending')
                    ->action(function (LocalCricketReport $record): void {
                        $record->update(['status' => 'reviewed']);
                        Notification::make()->title('Report marked as reviewed')->success()->send();
                    }),
                Tables\Actions\Action::make('dismiss')
                    ->label('Dismiss')
                    ->icon('heroicon-o-x-mark')
                    ->color('gray')
                    ->visible(fn (LocalCricketReport $record) => in_array($record->status, ['pending', 'reviewed'], true))
                    ->action(function (LocalCricketReport $record): void {
                        $record->update(['status' => 'dismissed']);
                        Notification::make()->title('Report dismissed')->success()->send();
                    }),
                Tables\Actions\Action::make('block_organiser')
                    ->label('Block Reported Organiser')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->visible(fn (LocalCricketReport $record) => $record->reported_user_id !== null && $record->status !== 'action_taken')
                    ->form([
                        Forms\Components\Textarea::make('local_blocked_reason')
                            ->label('Reason for Blocking')
                            ->required()
                            ->maxLength(255)
                            ->default(fn (LocalCricketReport $record) => LocalCricketReport::REASONS[$record->reason] ?? $record->reason),
                        Forms\Components\Textarea::make('admin_note')
                            ->label('Admin Note (Optional)')
                            ->rows(2),
                    ])
                    ->action(function (LocalCricketReport $record, array $data): void {
                        if ($record->reportedUser) {
                            $record->reportedUser->update([
                                'is_local_blocked' => true,
                                'local_blocked_reason' => $data['local_blocked_reason'],
                                'local_blocked_at' => now(),
                                'local_blocked_by' => auth()->id(),
                            ]);

                            LocalTournament::where('organizer_user_id', $record->reportedUser->id)
                                ->where('status', 'upcoming')
                                ->update(['status' => 'cancelled']);
                        }

                        $record->update([
                            'status' => 'action_taken',
                            'admin_note' => $data['admin_note'] ?? null,
                        ]);

                        Notification::make()
                            ->title('Organiser Blocked & Action Taken')
                            ->success()
                            ->send();
                    }),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLocalCricketReports::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
