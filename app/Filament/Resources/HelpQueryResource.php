<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HelpQueryResource\Pages\ListHelpQueries;
use App\Models\HelpQuery;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class HelpQueryResource extends Resource
{
    protected static ?string $model = HelpQuery::class;

    protected static ?string $navigationIcon = 'heroicon-o-question-mark-circle';

    protected static ?string $navigationGroup = 'Local Cricket';

    protected static ?string $navigationLabel = 'Help Queries';

    protected static ?string $modelLabel = 'Help Query';

    protected static ?string $pluralModelLabel = 'Help Queries';

    protected static ?int $navigationSort = 4;

    public static function getNavigationBadge(): ?string
    {
        $count = HelpQuery::where('status', HelpQuery::STATUS_NEW)->count();
        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('contact')
                    ->label('Mobile / Email')
                    ->searchable()
                    ->copyable(),
                Tables\Columns\TextColumn::make('category')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => HelpQuery::CATEGORIES[$state] ?? ucfirst($state)),
                Tables\Columns\TextColumn::make('message')
                    ->limit(60)
                    ->tooltip(fn (HelpQuery $record) => $record->message),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        HelpQuery::STATUS_NEW => 'New',
                        HelpQuery::STATUS_IN_PROGRESS => 'In Progress',
                        HelpQuery::STATUS_RESOLVED => 'Resolved',
                        default => ucfirst($state),
                    })
                    ->color(fn (string $state) => match ($state) {
                        HelpQuery::STATUS_NEW => 'warning',
                        HelpQuery::STATUS_IN_PROGRESS => 'info',
                        HelpQuery::STATUS_RESOLVED => 'success',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        HelpQuery::STATUS_NEW => 'New',
                        HelpQuery::STATUS_IN_PROGRESS => 'In Progress',
                        HelpQuery::STATUS_RESOLVED => 'Resolved',
                    ]),
                Tables\Filters\SelectFilter::make('category')
                    ->options(HelpQuery::CATEGORIES),
            ])
            ->actions([
                Tables\Actions\Action::make('in_progress')
                    ->label('In Progress')
                    ->color('info')
                    ->visible(fn (HelpQuery $record) => $record->status === HelpQuery::STATUS_NEW)
                    ->action(fn (HelpQuery $record) => $record->update(['status' => HelpQuery::STATUS_IN_PROGRESS])),
                Tables\Actions\Action::make('resolve')
                    ->label('Mark Resolved')
                    ->color('success')
                    ->visible(fn (HelpQuery $record) => $record->status !== HelpQuery::STATUS_RESOLVED)
                    ->action(fn (HelpQuery $record) => $record->update(['status' => HelpQuery::STATUS_RESOLVED])),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHelpQueries::route('/'),
        ];
    }
}
