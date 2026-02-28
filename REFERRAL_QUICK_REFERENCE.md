# Referral Module - Quick Reference Guide

## 🎯 What You Get

A complete referral system that lets your users earn money by inviting others to sign up.

### How It Works (User Perspective)
1. **User signs up** → Gets a unique referral code (e.g., `ABC12345`)
2. **User shares code** → Via social media, messaging, etc.
3. **Friend signs up with code** → Referrer instantly gets wallet credit
4. **Repeat** → Earn for each successful referral

### How It Works (Admin Perspective)
1. **Set reward amount** → In Settings, find "Referral Reward Amount"
2. **User signs up with code** → Code gets validated
3. **System credits wallet** → Referrer's wallet balance increases
4. **Money is tracked** → In wallet transaction history with type "referral"

## 📱 API Reference (3 endpoints)

### 1. Sign Up with Referral Code (Modified)
```
POST /api/V1/signup
```
**Optional new parameter:**
```json
{
    "referral_code": "ABC12345"
}
```

---

### 2. Get Referral Statistics
```
GET /api/V1/referral-stats
Authorization: Bearer {token}
```
**Response:**
```json
{
    "total_referrals": 5,
    "completed_referrals": 5,
    "total_reward_earned": 50.00,
    "referral_code": "XYZ98765"
}
```

---

### 3. Get Referred Users List
```
POST /api/V1/referred-users
Authorization: Bearer {token}

Body: {
    "limit": 50,
    "offset": 0
}
```

---

### 4. Validate Referral Code
```
POST /api/V1/validate-referral-code
Authorization: Bearer {token}

Body: {
    "referral_code": "ABC12345"
}
```
**Response:**
```json
{
    "is_valid": true,
    "referrer_name": "John Doe",
    "reward_amount": 10.00
}
```

## 🗄️ Database Changes

### New Columns in `users` Table
- `referral_code` (string, unique)
- `referred_by` (foreign key to user)

### New `referrals` Table
Tracks all referral transactions with:
- Referrer ID
- Referred user ID
- Reward amount
- Status (pending/completed/cancelled)

### Setting: `referral_reward_amount`
Default: 10.00 | Configurable in Admin Settings

## 📋 Configuration

### Admin Panel Setup
1. Go to **Settings → General Settings**
2. Find **"Referral Reward Amount"** (key: `referral_reward_amount`)
3. Update value as needed (works immediately for new signups)

### Default Values
```
Reward Amount: 10.00 (your currency)
Referral Code Length: 8 characters
Status on Signup: Active
```

## 🔧 Implementation Details

### Files Created (5)
```
database/migrations/2026_02_16_111319_add_referral_fields_to_users_table.php
database/migrations/2026_02_16_111339_create_referrals_table.php
database/migrations/2026_02_16_111627_add_referral_reward_setting_to_general_settings.php
app/Models/Referral.php
app/Services/ReferralService.php
```

### Files Modified (4)
```
app/Models/User.php
app/Http/Controllers/Api/V1/GuestController.php
app/Http/Controllers/Api/V1/UserController.php
routes/api.php
```

## ✅ Verification Checklist

- [x] Migrations applied (run `php artisan migrate`)
- [x] Services in place (ReferralService)
- [x] Models updated (User, Referral)
- [x] Controllers updated (GuestController, UserController)
- [x] Routes added (api.php)
- [x] Settings seed added (GeneralSetting)
- [x] Syntax verified (all files)
- [x] No dependency conflicts

## 🚀 Test Your Setup

### Test 1: Create User A
```
POST /api/V1/signup
Response: User A gets referral code "ABC12345"
```

### Test 2: Sign User B with Referral
```
POST /api/V1/signup
Body: { "referral_code": "ABC12345", ... }
Check: User A's wallet increased by 10.00
```

### Test 3: Check User A's Referrals
```
GET /api/V1/referral-stats
With User A's token
Response shows: 1 referral, 10.00 earned
```

## 📊 Useful Queries

### Check Referral Records
```sql
SELECT * FROM referrals WHERE status = 'completed';
```

### Check Wallet Transactions
```sql
SELECT * FROM wallet_transactions WHERE type = 'referral';
```

### Check Referral Setting
```sql
SELECT * FROM general_settings WHERE unique_name = 'referral_reward_amount';
```

## 🔒 Security Features

✅ Unique referral codes (guaranteed by DB)
✅ Can't refer yourself (service validation)
✅ Can't double-refer same person (DB constraint)
✅ All transactions tracked
✅ Uses existing secure wallet system
✅ Authentication required for endpoints
✅ Foreign key integrity

## 💡 Frontend Tips

### Show in User Profile
- Display their referral code prominently
- Add "Copy to Clipboard" button
- Show "Share" buttons (WhatsApp, Facebook, etc.)

### During Signup
- Optional referral code field
- Show "Enter a referral code to earn rewards!"
- Real-time validation feedback
- Show referrer's name if valid

### Create Dashboard
- Total referrals count
- Total earnings
- List of referred users
- Earned money in wallet

## ⚡ Performance Notes

- Referral validation: Real-time (instant)
- Wallet credit: Immediate (sync operation)
- Referral stats: Cached (recommend Redis for scale)
- No delay in signup process

## 📞 Need Help?

1. **Syntax Errors?** → Run `php -l [file.php]`
2. **Routes Not Found?** → Run `php artisan route:list`
3. **Migrations Failed?** → Check `php artisan migrate:status`
4. **Database Issues?** → Check foreign key constraints
5. **Wallet Not Crediting?** → Check GeneralSetting value
6. **Code Not Generating?** → Check User model relations

## 🔄 Future Enhancements

- Multi-level referrals (earn % of referred user's purchases)
- Referral campaigns with time limits
- Bonus milestones (refer 5 users = extra bonus)
- Referral leaderboards
- Email notifications
- Referral code analytics

## 📄 Documentation Files

- `REFERRAL_MODULE.md` - Complete detailed documentation
- `REFERRAL_IMPLEMENTATION_SUMMARY.md` - Implementation overview
- `REFERRAL_QUICK_REFERENCE.md` - This file

---

**Status:** ✅ Ready to Use  
**Created:** February 16, 2026  
**Laravel Version:** 10.50.0
