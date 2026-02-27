<?php

namespace App\Filament\Resources\RoomTypes\RelationManagers;

use Closure;
use Filament\Tables\Table;
use Filament\Schemas\Schema;
use Filament\Facades\Filament;
use Filament\Actions\EditAction;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
// use Filament\Actions\AssociateAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\DissociateAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\DatePicker;
use Filament\Actions\DissociateBulkAction;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Resources\RelationManagers\RelationManager;

class SeasonalPricingsRelationManager extends RelationManager
{
    protected static string $relationship = 'seasonalPricings';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('season_name')
                    ->required()
                    ->label('Season Name')
                    ->placeholder('e.g., High Season, Summer, Holiday')
                    ->helperText('Give this pricing period a descriptive name')
                    ->rules([
                        fn(Get $get): Closure => function (string $attribute, $value, Closure $fail) use ($get) {
                            $roomTypeId = $this->getOwnerRecord()->id;
                            $seasonName = $value;
                            $seasonpricings = \App\Models\SeasonalPricing::where('room_type_id', $roomTypeId)
                                ->where('season_name', $seasonName)
                                ->exists();
                            if ($seasonpricings) {
                                $fail('The season name must be unique for the selected room type.');
                            }
                        }
                    ]),
                DatePicker::make('start_date')
                    ->required()
                    ->label('Start Date')
                    ->helperText('When this pricing becomes active')
                    ->rules([
                        fn(Get $get): Closure => function (string $attribute, $value, Closure $fail) use ($get) {
                            $startDate = $value;
                            $endDate = $get('end_date');
                            $roomTypeId = $this->getOwnerRecord()->id;
                            if ($endDate && $value > $endDate) {
                                $fail('The start date must be on or before the end date.');
                            }
                            $seasonpricings = \App\Models\SeasonalPricing::where('room_type_id', $roomTypeId)
                                ->where(function ($query) use ($startDate, $endDate) {
                                    $query->whereBetween('start_date', [$startDate, $endDate])
                                        ->orWhereBetween('end_date', [$startDate, $endDate])
                                        ->orWhere(function ($query) use ($startDate, $endDate) {
                                            $query->where('start_date', '<=', $startDate)
                                                ->where('end_date', '>=', $endDate);
                                        });
                                })
                                ->exists();
                            if ($seasonpricings) {
                                $fail('The selected date range overlaps with an existing seasonal pricing for this room type.');
                            }
                              
                        }
                    ]),
                DatePicker::make('end_date')
                    ->required()
                    ->label('End Date')
                    ->helperText('Must be on or after start date')
                    ->rules([
                        fn(Get $get): Closure => function (string $attribute, $value, Closure $fail) use ($get) {
                            $endDate = $value;
                            $startDate = $get('start_date');
                            $roomTypeId = $this->getOwnerRecord()->id;
                            if ($startDate && $value < $startDate) {
                                $fail('The end date must be on or after the start date.');
                            }
                            $seasonpricings = \App\Models\SeasonalPricing::where('room_type_id', $roomTypeId)
                                ->where(function ($query) use ($startDate, $endDate) {
                                    $query->whereBetween('start_date', [$startDate, $endDate])
                                        ->orWhereBetween('end_date', [$startDate, $endDate])
                                        ->orWhere(function ($query) use ($startDate, $endDate) {
                                            $query->where('start_date', '<=', $startDate)
                                                ->where('end_date', '>=', $endDate);
                                        })->where('property_id', Filament::getTenant()->id);
                                })
                                ->exists();
                            if ($seasonpricings) {
                                $fail('The selected date range overlaps with an existing seasonal pricing for this room type.');
                            }
                              
                        }
                    ]),
                TextInput::make('price_per_night')
                    ->required()
                    ->numeric()
                    ->label('Price Per Night')
                    ->prefix('KES')
                    ->step(0.01)
                    ->helperText('Override price for this season'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('season_name')
            ->columns([
                TextColumn::make('roomType.name')
                    ->label('Room Type')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('season_name')
                    ->searchable(),
                TextColumn::make('start_date')
                    ->date()
                    ->sortable(),
                TextColumn::make('end_date')
                    ->date()
                    ->sortable(),
                TextColumn::make('price_per_night')
                    ->numeric()
                    ->sortable(),               
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                // DissociateAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DissociateBulkAction::make(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
