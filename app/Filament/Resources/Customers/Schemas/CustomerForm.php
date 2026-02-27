<?php

namespace App\Filament\Resources\Customers\Schemas;

use Filament\Schemas\Schema;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\FileUpload;

class CustomerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                // Select::make('property_id')
                //     ->relationship('property', 'name')
                //     ->required(),
                TextInput::make('full_name')
                    ->required(),
                TextInput::make('email')
                    ->label('Email address')
                    ->email()
                    ->unique(modifyRuleUsing: fn($rule) => $rule->where('property_id', Filament::getTenant()->id)),
                TextInput::make('phone')
                    ->tel()
                    ->unique(modifyRuleUsing: fn($rule) => $rule->where('property_id', Filament::getTenant()->id)),
                FileUpload::make('id_copy_path')
                    ->label('ID Copy')
                    ->directory('customers/id-copies')
                    ->disk('public')
                    ->maxFiles(1) 
                    ->preserveFilenames()
                    ->helperText('Upload a file related to this customer, such as an ID or contract.'),
                // TextInput::make('id_copy_path'),

            ]);
    }
}
