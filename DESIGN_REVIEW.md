# Database Design & Relationships Review

## Overview
Your B&B Property Management system has a well-structured database design with proper foreign key relationships. Here's a comprehensive analysis:

---

## Database Schema & Relationships

### 1. **Properties** (Core Entity)
- **Table**: `properties`
- **Purpose**: Represents individual properties/accommodations
- **Key Fields**: name, slug, type, address, check_out_time, is_active
- **Relationships**:
  - ✅ HasMany: `users` (through pivot table `property_users`)
  - ✅ HasMany: `room_types`
  - ✅ HasMany: `payment_methods`
  - ✅ HasMany: `customers`
  - ✅ HasMany: `rooms`

### 2. **Users & Property Users** (Multi-tenancy)
- **Tables**: `users`, `property_users`
- **Purpose**: Manage property managers/staff with multi-tenancy support
- **Relationships**:
  - ✅ User BelongsToMany Property (via `property_users`)
  - ✅ Property BelongsToMany User (via `property_users`)
  - ✅ PropertyUser Uses `BelongsToProperty` trait

### 3. **Room Types** (Pricing Template)
- **Table**: `room_types`
- **Purpose**: Define room categories with base pricing
- **Key Fields**: property_id, name, price_per_night, max_occupancy
- **Relationships**:
  - ✅ BelongsTo: Property
  - ✅ HasMany: `seasonal_pricings`
  - ✅ HasMany: `rooms`
- **Uses**: `BelongsToProperty` trait ✅

### 4. **Seasonal Pricing** (Dynamic Pricing)
- **Table**: `seasonal_pricings`
- **Purpose**: Override room type pricing for specific date ranges
- **Key Fields**: room_type_id, start_date, end_date, price_per_night, season_name
- **Relationships**:
  - ✅ BelongsTo: RoomType
- **Note**: Could benefit from additional relationships

### 5. **Rooms** (Physical Units)
- **Table**: `rooms`
- **Purpose**: Individual room instances
- **Key Fields**: property_id, room_type_id, room_number, status
- **Relationships**:
  - ✅ BelongsTo: Property (via `BelongsToProperty` trait)
  - ✅ BelongsTo: RoomType
  - ✅ HasMany: `bookings`
  - ✅ HasMany: `damages`
- **Uses**: `BelongsToProperty` trait ✅

### 6. **Customers** (Guest/Visitor)
- **Table**: `customers`
- **Purpose**: Stores guest/customer information
- **Key Fields**: property_id, full_name, email, phone, id_copy_path
- **Relationships**:
  - ✅ BelongsTo: Property (via `BelongsToProperty` trait)
  - ✅ HasMany: `bookings`
- **Uses**: `BelongsToProperty` trait ✅

### 7. **Bookings** (Core Reservation)
- **Table**: `bookings`
- **Purpose**: Main booking records with pricing snapshots
- **Key Fields**: property_id, customer_id, room_id, check_in_date, check_out_date, pricing info, deposit info, totals
- **Relationships**:
  - ✅ BelongsTo: Property (via `BelongsToProperty` trait)
  - ✅ BelongsTo: Customer
  - ✅ BelongsTo: Room
  - ✅ HasMany: `payments`
  - ✅ HasMany: `damages`
- **Uses**: `BelongsToProperty` trait ✅

### 8. **Payment Methods** (Payment Options)
- **Table**: `payment_methods`
- **Purpose**: Define available payment methods per property
- **Key Fields**: property_id, name, description, is_active
- **Relationships**:
  - ✅ BelongsTo: Property (via `BelongsToProperty` trait)
  - ✅ HasMany: `payments`
- **Uses**: `BelongsToProperty` trait ✅

### 9. **Payments** (Transaction Records)
- **Table**: `payments`
- **Purpose**: Track payment transactions
- **Key Fields**: booking_id, payment_method_id, amount, payment_type, status, payment_date
- **Relationships**:
  - ✅ BelongsTo: Booking
  - ✅ BelongsTo: PaymentMethod
- **Note**: No `BelongsToProperty` trait, but inherits through Booking

### 10. **Damages** (Incident Tracking)
- **Table**: `damages`
- **Purpose**: Record property damage during stays
- **Key Fields**: booking_id, room_id, item_damaged, amount, description
- **Relationships**:
  - ✅ BelongsTo: Booking
  - ✅ BelongsTo: Room
- **Note**: No `BelongsToProperty` trait, but inherits through Booking

---

## Design Strengths ✅

1. **Multi-tenancy Support**: Proper use of `BelongsToProperty` trait for property isolation
2. **Proper Cascading**: All foreign keys use `cascadeOnDelete()` appropriately
3. **Pricing Strategy**: Separate room types and seasonal pricing allows flexible pricing models
4. **Snapshot Data**: Bookings store pricing snapshots (price_per_night, base_amount) preventing price history loss
5. **Deposit & Discount Tracking**: Comprehensive financial tracking in bookings
6. **Status Tracking**: Multiple status fields (rooms, bookings, payments, payment_methods)
7. **Timestamps**: All tables include created_at/updated_at for audit trails
8. **Filament Integration**: User model properly implements FilamentUser and HasTenants

---

## Observations & Recommendations

### Minor Observations:

1. **Room Number Uniqueness**:
   - Migration: `room_number` is `unique()` globally
   - ⚠️ **Issue**: Should be unique per property, not globally
   - **Fix**: Change to `$table->unique(['property_id', 'room_number']);`

2. **RoomType Name Uniqueness**:
   - Migration: Commented out `$table->unique(['property_id', 'name']);`
   - Consider enabling if room type names should be unique per property

3. **Customer Email**:
   - Currently `unique()` globally
   - ⚠️ **Consider**: Should customers from different properties be able to have the same email? If not, add property_id to uniqueness constraint

4. **Payment Date Field**:
   - Migration: Uses `dateTime('payment_date')` as a fillable field
   - ⚠️ **Consider**: Should default to `now()` if not provided?

5. **Missing Relationships**:
   - Property → Bookings (direct HasMany) - currently accessible only through rooms/customers
   - Suggestion: Add `public function bookings():HasMany` to Property model for convenience

6. **PropertyUser Relationship**:
   - ✅ Property relationship handled by `BelongsToProperty` trait (no explicit method needed)

### Data Integrity Recommendations:

1. **Damage Tracking**: Consider who reported the damage
   - Commented code in migration: `reported_by` foreign key
   - Recommendation: Re-enable if important for your business logic

2. **Deposits & Discount Types**:
   - Enums are well-defined (none, fixed, percentage)
   - ✅ Good practice

3. **Seasonal Pricing Validity**:
   - No validation that `end_date >= start_date`
   - Consider adding validation in SeasonalPricing model

4. **Room Status Options**:
   - Currently string type with no enum
   - ⚠️ Consider using enum instead: 'available', 'occupied', 'maintenance'
   - Same for Booking status: 'pending', 'confirmed', 'checked_in', 'checked_out', 'cancelled'

---

## Relationship Summary Table

| Model | Trait | BelongsTo | HasMany | BelongsToMany |
|-------|-------|-----------|---------|---------------|
| Property | - | - | Users, RoomTypes, PaymentMethods, Customers, Rooms | Users (pivot: property_users) |
| User | - | - | - | Properties (pivot: property_users) |
| PropertyUser | ✅ BelongsToProperty | Property, User | - | - |
| RoomType | ✅ BelongsToProperty | Property | SeasonalPricings, Rooms | - |
| SeasonalPricing | - | RoomType | - | - |
| Room | ✅ BelongsToProperty | Property, RoomType | Bookings, Damages | - |
| Customer | ✅ BelongsToProperty | Property | Bookings | - |
| Booking | ✅ BelongsToProperty | Property, Customer, Room | Payments, Damages | - |
| PaymentMethod | ✅ BelongsToProperty | Property | Payments | - |
| Payment | - | Booking, PaymentMethod | - | - |
| Damage | - | Booking, Room | - | - |

---

## Conclusion

Your design is **well-structured and follows Laravel best practices**. The use of the `BelongsToProperty` trait ensures proper multi-tenancy isolation. All major relationships are properly defined with appropriate constraints.

**Recommended Priority Fixes**:
1. Fix `room_number` uniqueness scope (global → per property)
2. Consider enabling RoomType name uniqueness (property scoped)
3. Add Property → Bookings relationship for convenience query access
4. Consider adding room/booking status enums instead of strings

The system is production-ready with these minor refinements.
