<?php

namespace App\Filament\Resources\SeasonalPricings;

use App\Filament\Resources\SeasonalPricings\Pages\CreateSeasonalPricing;
use App\Filament\Resources\SeasonalPricings\Pages\EditSeasonalPricing;
use App\Filament\Resources\SeasonalPricings\Pages\ListSeasonalPricings;
use App\Filament\Resources\SeasonalPricings\Pages\ViewSeasonalPricing;
use App\Filament\Resources\SeasonalPricings\Schemas\SeasonalPricingForm;
use App\Filament\Resources\SeasonalPricings\Schemas\SeasonalPricingInfolist;
use App\Filament\Resources\SeasonalPricings\Tables\SeasonalPricingsTable;
use App\Models\SeasonalPricing;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class SeasonalPricingResource extends Resource
{
    protected static ?string $model = SeasonalPricing::class;
    protected static string | UnitEnum | null $navigationGroup = 'SetUp';
    protected static ?int $navigationSort = 3;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return SeasonalPricingForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return SeasonalPricingInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SeasonalPricingsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSeasonalPricings::route('/'),
            'create' => CreateSeasonalPricing::route('/create'),
            'view' => ViewSeasonalPricing::route('/{record}'),
            'edit' => EditSeasonalPricing::route('/{record}/edit'),
        ];
    }
}
