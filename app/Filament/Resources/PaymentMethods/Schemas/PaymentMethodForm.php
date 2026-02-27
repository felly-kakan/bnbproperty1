<?php

namespace App\Filament\Resources\PaymentMethods\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class PaymentMethodForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                // Select::make('property_id')
                //     ->relationship('property', 'name')
                //     ->required(),
                TextInput::make('name')
                    ->required(),
                TextInput::make('description'),
                Toggle::make('is_active')
                    ->required()
                    ->default(true),
            ]);
    }
}
