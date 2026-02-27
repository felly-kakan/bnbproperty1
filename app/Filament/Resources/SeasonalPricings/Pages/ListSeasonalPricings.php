<?php

namespace App\Filament\Resources\SeasonalPricings\Pages;

use App\Filament\Resources\SeasonalPricings\SeasonalPricingResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSeasonalPricings extends ListRecords
{
    protected static string $resource = SeasonalPricingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
