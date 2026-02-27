<?php

namespace App\Filament\Resources\SeasonalPricings\Pages;

use App\Filament\Resources\SeasonalPricings\SeasonalPricingResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewSeasonalPricing extends ViewRecord
{
    protected static string $resource = SeasonalPricingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
