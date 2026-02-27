<?php

namespace App\Filament\Resources\SeasonalPricings\Pages;

use App\Filament\Resources\SeasonalPricings\SeasonalPricingResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditSeasonalPricing extends EditRecord
{
    protected static string $resource = SeasonalPricingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
