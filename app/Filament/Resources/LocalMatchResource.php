<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LocalMatchResource\Pages;
use App\Models\LocalMatch;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class LocalMatchResource extends Resource
{
    protected static ?string $model = LocalMatch::class;

    protected static ?string $navigationIcon = 'heroicon-o-trophy';

    protected static ?string $navigationGroup = 'Local Cricket';

    protected static ?string $navigationLabel = 'Local Matches';

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('public_id')->label('Public ID')->sortable()->searchable(),
                Tables\Columns\TextColumn::make('teamA.name')->label('Team A')->searchable(),
                Tables\Columns\TextColumn::make('teamB.name')->label('Team B')->searchable(),
                Tables\Columns\TextColumn::make('source_type')->label('Source')->badge(),
                Tables\Columns\TextColumn::make('status')->badge(),
                Tables\Columns\TextColumn::make('starts_at')->dateTime('d M Y, H:i')->sortable(),
            ])
            ->actions([
                Tables\Actions\Action::make('remove_stream')
                    ->label('Remove Stream')
                    ->color('warning')
                    ->visible(fn (LocalMatch $record) => !empty($record->streaming_video_id))
                    ->requiresConfirmation()
                    ->action(function (LocalMatch $record) {
                        $record->update([
                            'streaming_url' => null,
                            'streaming_video_id' => null,
                            'streaming_channel_name' => null,
                            'streaming_updated_at' => now(),
                        ]);
                    }),
                Tables\Actions\Action::make('cancel_match')
                    ->label('Cancel Match')
                    ->color('danger')
                    ->visible(fn (LocalMatch $record) => !in_array($record->status, [LocalMatch::STATUS_CANCELLED, LocalMatch::STATUS_COMPLETED], true))
                    ->form([
                        Forms\Components\Textarea::make('cancellation_reason')
                            ->label('Cancellation Reason')
                            ->required(),
                    ])
                    ->action(function (LocalMatch $record, array $data) {
                        $record->update([
                            'status' => LocalMatch::STATUS_CANCELLED,
                            'cancellation_reason' => $data['cancellation_reason'],
                            'cancelled_at' => now(),
                        ]);
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLocalMatches::route('/'),
        ];
    }
}
