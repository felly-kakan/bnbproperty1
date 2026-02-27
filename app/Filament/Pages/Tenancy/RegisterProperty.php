<?php

namespace App\Filament\Pages\Tenancy;

use App\Models\Property;
use Filament\Pages\Page;
use Illuminate\Support\Str;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Pages\Tenancy\RegisterTenant;
use Filament\Schemas\Components\Utilities\Set;

class RegisterProperty extends RegisterTenant
{
    // protected string $view = 'filament.pages.tenancy.register-property';
    public static function getLabel(): string
    {
        return 'Register property';
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255)
                    ->label('Property Name')
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug', Str::slug($state))),
                TextInput::make('slug'),
                TextInput::make('type')
                    ->label('Property Type')
                    ->placeholder('e.g., apartment, BNB, hotel, etc.'),
                TextInput::make('address')
                    ->maxLength(255)
                    ->label('Address'),
                Textarea::make('description')
                    ->label('Description')
                    ->autosize(),
                TimePicker::make('check_out_time')
                    ->label('Check-out Time')
                    ->default('10:00 AM')
                    ->required(),

            ]);
    }

    protected function handleRegistration(array $data): Property
    {
        $property = Property::create($data);

        $property->users()->attach(Auth::user());

        return $property;
    }
}
