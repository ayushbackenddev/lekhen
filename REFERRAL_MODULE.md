# Referral Module Documentation

## Overview
The referral module is a complete system that allows users to earn rewards by inviting other users to join the platform using their unique referral code. When a new user signs up with a referral code, the referrer automatically receives a predefined reward amount in their wallet.

## Features

### 1. **Unique Referral Code Generation**
   - Each user automatically receives a unique 8-character alphanumeric referral code upon signup
   - The code is stored in the `users` table under the `referral_code` column
   - Codes are guaranteed to be unique across the system

### 2. **Referral Tracking**
   - When a user signs up with a valid referral code, the system:
     - Links the new user to the referrer via the `referred_by` foreign key
     - Creates a referral record in the `referrals` table
     - Credits the referrer's wallet with the predefined reward amount

### 3. **Admin Configuration**
   - Admins can set the referral reward amount in the site settings module
   - Setting name: `referral_reward_amount`
   - Default reward: 10.00 (currency units)
   - The setting can be updated anytime from the admin panel

## Database Schema

### Users Table Additions
```sql
- referral_code (string, unique, nullable)
  └─ The unique code assigned to each user that others can use to refer them

- referred_by (unsignedBigInteger, nullable, foreign key)
  └─ References the user who referred this user (links to users.id)
```

### New Referrals Table
```sql
CREATE TABLE referrals (
    id (primary key)
    referrer_id (foreign key → users.id) - The user offering the referral
    referred_user_id (foreign key → users.id) - The new user who was referred
    reward_amount (decimal 10,2) - The reward credited to referrer
    status (enum: pending, completed, cancelled) - Status of the referral
    notes (text, nullable) - Additional information about the referral
    created_at, updated_at (timestamps)
    Unique constraint on (referrer_id, referred_user_id)
);
```

### Updated Wallet Transactions
The existing wallet transactions system now includes transaction types for referrals:
- Type: `'referral'` - Tracks referral rewards
- Meta includes: `referral_id`, `referred_user_id`, `referred_user_name`

## API Endpoints

### 1. **User Signup with Referral (Modified)**
**Endpoint:** `POST /api/V1/signup`

**Request:**
```json
{
    "first_name": "John",
    "last_name": "Doe",
    "email": "john@example.com",
    "password": "SecurePassword123!",
    "country_code": "+1",
    "mobile": "1234567890",
    "device_id": "device123",
    "device_token": "token123",
    "device_type": "android",
    "referral_code": "ABC12345"  // Optional - new field
}
```

**Response:**
- If referral code is valid and processed, the referrer's wallet is credited immediately
- The new user's `referred_by` field is populated with the referrer's ID

---

### 2. **Get Referral Statistics**
**Endpoint:** `GET /api/V1/referral-stats`
**Authentication:** Required (Bearer token)

**Response:**
```json
{
    "code": 200,
    "message": "Success",
    "data": {
        "total_referrals": 5,
        "completed_referrals": 5,
        "total_reward_earned": 50.00,
        "referral_code": "XYZ98765"
    }
}
```

---

### 3. **Get List of Referred Users**
**Endpoint:** `POST /api/V1/referred-users`
**Authentication:** Required (Bearer token)

**Request Parameters:**
```json
{
    "limit": 50,
    "offset": 0
}
```

**Response:**
```json
{
    "code": 200,
    "message": "Success",
    "data": [
        {
            "id": 2,
            "name": "Alice Smith",
            "email": "alice@example.com",
            "mobile": "+1987654321",
            "reward_amount": 10.00,
            "status": "completed",
            "referred_date": "2026-02-16T12:00:00Z"
        },
        {
            "id": 3,
            "name": "Bob Johnson",
            "email": "bob@example.com",
            "mobile": "+1987654322",
            "reward_amount": 10.00,
            "status": "completed",
            "referred_date": "2026-02-16T13:00:00Z"
        }
    ]
}
```

---

### 4. **Validate Referral Code**
**Endpoint:** `POST /api/V1/validate-referral-code`
**Authentication:** Required (Bearer token)

**Request:**
```json
{
    "referral_code": "ABC12345"
}
```

**Response (Valid Code):**
```json
{
    "code": 200,
    "message": "Success",
    "data": {
        "is_valid": true,
        "referrer_name": "John Doe",
        "reward_amount": 10.00
    }
}
```

**Response (Invalid Code):**
```json
{
    "code": 412,
    "message": "Error: Invalid referral code"
}
```

## Implementation Files

### Created Files
1. **[Migration: add_referral_fields_to_users_table.php](database/migrations/2026_02_16_111319_add_referral_fields_to_users_table.php)**
   - Adds `referral_code` and `referred_by` columns to users table

2. **[Migration: create_referrals_table.php](database/migrations/2026_02_16_111339_create_referrals_table.php)**
   - Creates the referrals table for tracking referral transactions

3. **[Migration: add_referral_reward_setting_to_general_settings.php](database/migrations/2026_02_16_111627_add_referral_reward_setting_to_general_settings.php)**
   - Adds the referral reward amount setting (default: 10.00)

4. **[Model: Referral.php](app/Models/Referral.php)**
   - Represents a referral transaction
   - Relationships: belongsTo `User` (referrer), belongsTo `User` (referred user)

5. **[Service: ReferralService.php](app/Services/ReferralService.php)**
   - Core business logic for the referral module
   - Methods:
     - `generateReferralCode()` - Generate unique referral codes
     - `processReferral()` - Handle referral signup and wallet credit
     - `getReferralRewardAmount()` - Get configured reward amount
     - `getReferralStats()` - Get user's referral statistics
     - `getReferredUsers()` - Get paginated list of referred users

### Modified Files
1. **[User.php](app/Models/User.php)**
   - Added relationships: `referrals()`, `referredBy()`

2. **[GuestController.php](app/Http/Controllers/Api/V1/GuestController.php)**
   - Injected `ReferralService` dependency
   - Modified `signup()` method to generate referral code and process referrals

3. **[UserController.php](app/Http/Controllers/Api/V1/UserController.php)**
   - Added `getReferralStats()` method
   - Added `getReferredUsers()` method
   - Added `validateReferralCode()` method

4. **[routes/api.php](routes/api.php)**
   - Added three new referral endpoints

## How It Works

### User Signup Flow
```
1. User enters signup form with optional referral_code
2. System validates all inputs
3. Creates new user with unique referral_code
4. If referral_code provided:
   - Validates the referral code exists
   - Checks referrer is not the new user themselves
   - Creates Referral record
   - Updates user's referred_by field
   - Credits referrer's wallet with reward_amount
   - Marks referral as 'completed'
5. User is logged in and token is returned
```

### Earning Rewards
- **Referrer earns:** Predefined amount (default: 10.00) per successful referral
- **Earnings are:** Immediately credited to wallet
- **Tracked in:** Wallet transactions with type 'referral'
- **Visible in:** User's wallet history and referral stats

## Admin Management

### Updating Reward Amount
Admins can change the referral reward amount through the site settings module:
1. Navigate to Settings → General Settings
2. Find "Referral Reward Amount"  (Key: `referral_reward_amount`)
3. Update the value (e.g., from 10.00 to 15.00)
4. Save changes

**Note:** New reward amounts apply only to future referrals. Past referrals are not affected.

## Frontend Integration Tips

### When User Signs Up
- **Show referral code immediately** in profile after first login
- **Allow copying** the code with one click
- **Display share message** like "Invite a friend and both earn rewards!"

### In User's Profile
- **Display referral code** prominently
- **Show referral stats:**
  - Total referrals
  - Completed referrals
  - Total earnings from referrals
- **Show list of referred users** with names and dates
- **Allow sharing** through social media/messaging

### During Signup
- **Optional referral code field** at the end of signup form
- **Show referrer's name** if code is entered
- **Display reward amount** that will be credited
- **Show validation feedback** immediately (real-time validation)

## Security Considerations

1. **Duplicate Referrals:** System prevents same user from being referred twice
2. **Self-Referrals:** System blocks users from using their own referral code
3. **Code Uniqueness:** Guaranteed via database unique constraint
4. **Wallet Security:** Uses existing wallet transaction system with proper auditing
5. **Verification:** Referral codes are validated before processing

## Testing

### Test Cases

#### Test 1: Basic Signup with Referral Code
```
User A signs up with referral code from User B
Expected: User A.referred_by = User B.id, User B wallet credited with reward
```

#### Test 2: Invalid Referral Code
```
User C attempts signup with non-existent referral code "INVALID"
Expected: User created but referred_by is null, no wallet credit
```

#### Test 3: Self-Referral Attempt
```
User D tries to use their own referral code
Expected: Signup succeeds but referral is not processed
```

#### Test 4: Duplicate Referral Prevention
```
User E already referred by User F attempts second referral from same user
Expected: First referral is counted, second referral blocked
```

#### Test 5: Admin Updates Reward Amount
```
Admin changes reward from 10 to 20
New user signs up with referral code
Expected: Referrer receives 20.00, not 10.00
```

## Future Enhancements

- [ ] Multi-level referral bonuses (earn % of referred user's purchases)
- [ ] Referral campaigns with different reward amounts
- [ ] Referral leaderboards
- [ ] Email notifications for successful referrals
- [ ] Referral code expiry dates
- [ ] Minimum purchase requirement before reward deduction
- [ ] Referral code analytics and insights
- [ ] Social sharing integration (WhatsApp, Facebook, etc.)

## Troubleshooting

### Issue: Referral Code Not Generating
**Solution:** Ensure migrations have been run: `php artisan migrate`

### Issue: Wallet Not Being Credited
**Solution:** 
- Check `referral_reward_amount` setting in general_settings table
- Verify Wallet model has proper relationship setup
- Check wallet transactions table for error logs

### Issue: Duplicate Referral Allowed
**Solution:** Database unique constraint should prevent this. If issue persists, check migrations were properly applied.

## Support

For more information or issues, please contact the development team.
