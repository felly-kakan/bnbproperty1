<?php

namespace App\Filament\Resources\RoomTypes\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class RoomTypeInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns([
                'default' => 1,
                'md' => 3,
                'xl' => 3,
            ])
            ->components([

                // TextEntry::make('property.name')
                //     ->label('Property'),
                // TextEntry::make('name'),
                TextEntry::make('price_per_night')
                    ->numeric(),
                TextEntry::make('max_occupancy')
                    ->numeric(),
                IconEntry::make('is_active')
                    ->boolean(),
                TextEntry::make('description')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
