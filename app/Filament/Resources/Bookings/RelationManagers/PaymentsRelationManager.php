<?php

namespace App\Filament\Resources\Bookings\RelationManagers;

use Carbon\Carbon;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('payment_method_id')
                    ->label('Payment Method')
                    ->options(function () {
                        $propertyId = Filament::getTenant()->id; // current tenant
                        return \App\Models\PaymentMethod::where('property_id', $propertyId)
                            ->where('is_active', true)
                            ->pluck('name', 'id');
                    }),
                TextInput::make('amount')
                    ->required()
                    ->numeric()
                    ->minValue(0.01),
                Select::make('payment_type')
                    ->options(['deposit' => 'Deposit','charge' => 'Charge','final' => 'Final', 'other' => 'Other']),
                DateTimePicker::make('payment_date')
                    ->required()
                    ->label('Payment Date')
                    ->helperText('When the payment was made')
                    ->default(now()),
            ]);
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('paymentMethod.name')
                    ->label('Payment method'),
                TextEntry::make('amount')
                    ->numeric(),
                TextEntry::make('payment_type'),
                TextEntry::make('payment_date')
                    ->dateTime(),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('amount')
            ->columns([
                TextColumn::make('paymentMethod.name')
                    ->searchable(),
                TextColumn::make('amount')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('payment_type')
                    ->searchable(),
                TextColumn::make('payment_date')
                    ->dateTime()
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
                CreateAction::make()
                    ->visible(fn () => $this->getOwnerRecord()->payment_status !== 'paid')
                    ->before(function (CreateAction $action, array $data) {
                        $booking = $this->getOwnerRecord();
                        
                        // Validate payment date is not in the future
                        $paymentDate = Carbon::parse($data['payment_date']);
                        if ($paymentDate->gt(now())) {
                            Notification::make()
                                ->title('Payment date cannot be in the future')
                                ->danger()
                                ->send();
                            // throw new Halt();
                            $action->halt();
                        }
                        
                        // Validate payment date is not before check-in date
                        if ($paymentDate->lt(Carbon::parse($booking->check_in_date))) {
                            Notification::make()
                                ->title('Payment date cannot be before check-in date')
                                ->danger()
                                ->send();
                            // throw new Halt();
                            $action->halt();
                        }
                        
                        // Validate payment amount does not exceed remaining amount due
                        $totalPaid = $booking->payments()->sum('amount');
                        $totalBookingAmount = $booking->room_total + $booking->charges()->sum('amount');
                        $remainingAmount = $totalBookingAmount - $totalPaid;
                        
                        if ($data['amount'] > $remainingAmount) {
                            Notification::make()
                                ->title('Payment amount cannot exceed remaining amount of ' . $remainingAmount)
                                ->danger()
                                ->send();
                            $action->halt();
                        }
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make()
                ->visible(fn ($record) => $this->getOwnerRecord()->status !== 'checked_out'), // Only show edit action if booking is not fully paid
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
