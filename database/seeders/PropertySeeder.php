<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Property;
use App\Models\RoomType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

use function Symfony\Component\Clock\now;

class PropertySeeder extends Seeder
{
    use WithoutModelEvents;
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = Auth::user() ?? User::first();
        if (! $user) {
            $user = User::create([
                // 'name' => 'owner',
                'email' => 'owner@example.com',
                'password' => Hash::make('password'),
                'first_name' => 'Owner',
                'last_name' => 'User',
                'username' => 'owneruser',
                'phone' => '1234567890',

            ]);
        }
        $property1 = Property::create([
            'name' => 'oasis',
            'slug' => 'oasis-apartment',
            'type' => 'bnb',
            'address' => '123 Main St, Anytown, USA',
            'description' => 'This is the default property.',
            'check_out_time' => '10:00:00'
        ]);

        $property1->users()->attach($user);
        $property2 = Property::create([
            'name' => 'sunset',
            'slug' => 'sunset-villa',
            'type' => 'bnb',
            'address' => '456 Elm St, Othertown, USA',
            'description' => 'This is the second property.',
            'check_out_time' => '11:00:00'
        ]);
        $property2->users()->attach($user);
        // create room types for both properties
        $roomType1 = RoomType::create([
            'property_id' => $property1->id,
            'name' => 'Standard Room',
            'description' => 'A cozy room with basic amenities.',
            'price_per_night' => 3000.00,
            'max_occupancy' => 2,
            'is_active' => true

        ]);
        $roomType2 = RoomType::create([
            'property_id' => $property1->id,
            'name' => 'One Bedroom Suite',
            'description' => 'A spacious room with premium amenities.',
            'price_per_night' => 4500.00,
            'max_occupancy' => 4,
            'is_active' => true
            
        ]);
        //  create rooms for property 1
        $roomType1->rooms()->createMany([
            ['property_id' => $property1->id, 'room_number' => '101', 'room_type_id' => $roomType1->id, 'status' => 'available'],
            ['property_id' => $property1->id, 'room_number' => '102', 'room_type_id' => $roomType1->id, 'status' => 'available'],
            ['property_id' => $property1->id, 'room_number' => '201', 'room_type_id' => $roomType1->id, 'status' => 'available'],
        ]);
        $roomType2->rooms()->createMany([
            ['property_id' => $property1->id, 'room_number' => '301', 'room_type_id' => $roomType2->id, 'status' => 'available'],
            ['property_id' => $property1->id, 'room_number' => '302', 'room_type_id' => $roomType2->id, 'status' => 'available'],
        ]);
        // create customers for property 1
        $property1->customers()->createMany([
            ['full_name' => 'John Doe', 'email' => 'john.doe@example.com'],
            ['full_name' => 'Jane Smith', 'email' => 'jane.smith@example.com'],
        ]);
        // create payment methods for property 1
        $property1->paymentMethods()->createMany([
            ['name' => 'Credit Card'],
            ['name' => 'PayPal'],
            ['name' => 'Bank Transfer'],
            ['name' => 'Cash'],
        ]);
        // seasonal pricing for property 1
        $roomType1->seasonalPricings()->createMany([
            [ 
                'season_name' => 'Holiday Season',
                'start_date' => now(),
                'end_date' =>'2026-03-12',
                'price_per_night' => 3500.00,
                'property_id' => $property1->id
            ],
        ]);
    }
}
