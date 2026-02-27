<?php

namespace App\Filament\Resources\Bookings\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class BookingInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('property.name')
                    ->label('Property'),
                TextEntry::make('customer.full_name')
                    ->label('Customer'),
                TextEntry::make('roomType.name')
                    ->label('Room Type'),
                TextEntry::make('room.room_number')
                    ->label('Room Number'),
                TextEntry::make('check_in_date')
                    ->date(),
                TextEntry::make('check_out_date')
                    ->date(),
                TextEntry::make('number_of_nights')
                    ->numeric(),
                TextEntry::make('price_per_night')
                    ->numeric(),
                TextEntry::make('base_amount')
                    ->numeric(),
                TextEntry::make('discount_type')
                    ->badge(),
                TextEntry::make('discount_value')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('discount_amount')
                    ->numeric(),
                TextEntry::make('deposit_type')
                    ->badge(),
                TextEntry::make('deposit_value')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('deposit_amount')
                    ->numeric(),
                TextEntry::make('room_total')
                    ->numeric(),
                TextEntry::make('amount_paid')
                    ->numeric(),
                TextEntry::make('amount_due')
                    ->numeric(),
                TextEntry::make('status')
                    ->badge(),
                TextEntry::make('payment_status')
                    ->badge(),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
