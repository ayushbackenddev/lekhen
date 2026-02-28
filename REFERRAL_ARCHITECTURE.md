# Referral System Architecture

## System Flow Diagram

```
┌─────────────────────────────────────────────────────────────────────┐
│                    REFERRAL SYSTEM FLOW                              │
└─────────────────────────────────────────────────────────────────────┘

                          SIGNUP FLOW
                          
User A Signup (No Referral)
│
├─→ POST /api/V1/signup
├─→ Validate email, mobile, password
├─→ Generate unique referral code (e.g., ABC12345)
├─→ Create User A record
├─→ User A.referral_code = "ABC12345"
├─→ User A.referred_by = NULL
└─→ Response: User A authenticated ✓


User B Signup (With Referral Code)
│
├─→ POST /api/V1/signup + referral_code: "ABC12345"
├─→ Validate email, mobile, password
├─→ Generate unique referral code for User B
├─→ Check if "ABC12345" exists
├─→ Check User B ≠ referrer
├─→ Create User B record
│
├─→ CREATE Referral Record
│  ├─ referrer_id = A.id
│  ├─ referred_user_id = B.id
│  ├─ reward_amount = 10.00 (from settings)
│  └─ status = "pending"
│
├─→ UPDATE User B
│  └─ referred_by = A.id
│
├─→ CREDIT User A's Wallet
│  ├─ Wallet::for(A.id)->credit(10.00, meta, 'referral')
│  ├─ Create wallet_transaction record
│  │  ├─ type = 'referral'
│  │  ├─ direction = 'credit'
│  │  ├─ amount = 10.00
│  │  └─ meta = {referral_id: 1, referred_user_id: B.id, ...}
│  └─ User A.wallet.balance += 10.00
│
├─→ UPDATE Referral Status
│  └─ status = "completed"
│
└─→ Response: User B authenticated ✓
    User A has earned 10.00 ✓


                    DATA RELATIONSHIPS
                    
┌─────────┐         ┌?────────────┐         ┌──────────┐
│  Users  │         │ Referrals   │         │ Wallets  │
├────────┤         ├────────────┤         ├────────┤
│ id     │ 1───────│referrer_id │         │ id     │
│ name   │         │ referred.. │ ────┐   │balance │
│ email  │ ◄────── │ status     │     │   │user_id │
│        │         │            │     └──→├────────┤
│ referra│         └────────────┘         │ trans..│
│_by     │                                └────────┘
│        │         ┌─────────────┐
│ referra│ ────────│WalletTrans  │
│l_code  │         ├─────────────┤
└────────┘         │type ='ref..'│
                   │direction    │
                   │amount       │
                   │meta         │
                   └─────────────┘


                   REWARD FLOW
                   
Settings                     User Wallet
┌──────────────────┐         ┌──────────────┐
│ referral_reward_ │         │ Wallet       │
│ amount = 10.00   │         ├──────────────┤
└────────┬─────────┘         │balance = 0   │
         │                   │user_id = 1   │
         │  (on referral)    └──────┬───────┘
         ↓                          │
    ┌────────────┐                 │
    │ Referral   │                 │
    │ Created    │                 │
    │ stat=pending│                │
    └─────┬──────┘                 │
          │                        │
          ↓                        │
    ┌───────────────┐              │
    │ Credit amount │              │
    │ (10.00)       │ ────────────→│
    └───────────────┘              │
          │                        │
          ↓                        ↓
    [Referral                 [Wallet balance
     status =                  updated]
     completed]


                 API ENDPOINTS MAP
                 
Unauthenticated:
├── POST /api/V1/signup
│   └─ Optional: referral_code parameter
│

Authenticated:
├── GET /api/V1/referral-stats
│   ├─ Returns: total_referrals
│   ├─ Returns: completed_referrals
│   ├─ Returns: total_reward_earned
│   └─ Returns: referral_code
│
├── POST /api/V1/referred-users
│   ├─ Input: limit, offset
│   └─ Returns: List of referred users
│
└── POST /api/V1/validate-referral-code
    ├─ Input: referral_code
    └─ Returns: is_valid, referrer_name, reward_amount


              DATABASE SCHEMA
              
users table (modifications):
┌─────────────────────────────┐
│ id              (PK)        │
│ email           (unique)    │
│ ...existing fields...       │
│                             │
│ ✨ NEW FIELDS              │
│ referral_code  (unique)     │──┐
│ referred_by    (FK) ───────→├──┼──→ users.id
└─────────────────────────────┘  │

referrals table (new):
┌─────────────────────────────┐
│ id               (PK)       │
│ referrer_id      (FK) ──────┼──→ users.id
│ referred_user_id (FK) ──────┼──→ users.id
│ reward_amount    (decimal)  │
│ status           (enum)     │
│ notes            (text)     │
│ created_at,updated_at       │
│ Unique(referrer_id,         │
│        referred_user_id)    │
└─────────────────────────────┘

wallet_transactions (modifications):
┌─────────────────────────────┐
│ ...existing fields...       │
│                             │
│ type = 'referral'           │◄─ New transaction type
│ meta = {                    │
│   'referral_id': 1,         │
│   'referred_user_id': 2,    │
│   'referred_user_name':...  │
│ }                           │
└─────────────────────────────┘

general_settings (modifications):
┌─────────────────────────────┐
│ ...existing settings...     │
│                             │
│ label = 'Referral...'       │◄─ New setting
│ unique_name =               │
│   'referral_reward_amount'  │
│ value = '10.00'             │
└─────────────────────────────┘


          VALIDATION FLOW
          
User Enters Referral Code
│
├─→ Is code format valid?
│   ├─ No → Error
│   └─ Yes ↓
│
├─→ Does code exist in DB?
│   ├─ No → Error "Invalid referral code"
│   └─ Yes ↓
│
├─→ Is referrer different from user?
│   ├─ No → Error "Cannot use own code"
│   └─ Yes ↓
│
├─→ Is this a duplicate referral?
│   ├─ No → OK
│   └─ Yes → Block (DB constraint)
│
└─→ All checks passed → Process referral ✓


          STATE TRANSITIONS
          
User A (Referrer)              User B (Referred)
┌──────────────┐              ┌──────────────┐
│ No referrals │              │ Not referred │
│ Earned: 0    │              │              │
└───────┬──────┘              └─────┬────────┘
        │                           │
        │ User B signs up           │
        │ with A's code             │
        │                           │
        ↓                           ↓
┌──────────────────┐        ┌──────────────────┐
│ 1 referral       │        │ referred_by=A.id │
│ Earned: 10.00    │        │ referral_code=XYZ│
│ Wallet: +10.00   │        │ Signup complete  │
└──────────────────┘        └──────────────────┘
        │                           │
        │ User C signs up           │
        │ with A's code             │
        │                           │
        ↓                           ↓
┌──────────────────┐        ┌──────────────────┐
│ 2 referrals      │        │ referred_by=A.id │
│ Earned: 20.00    │        │ referral_code=MNO│
│ Wallet: +20.00   │        │ Signup complete  │
└──────────────────┘        └──────────────────┘


                TRANSACTION LOG
                
wallet_transactions entries:
┌──────┬──────┬──────┬─────────┬──────────────────────────────┐
│type  │direc │amnt  │user_id  │ meta                         │
├──────┼──────┼──────┼─────────┼──────────────────────────────┤
│ref.  │credit│10.00 │ 1 (A)   │{refId:1, refUser:2, name:B} │
│ref.  │credit│10.00 │ 1 (A)   │{refId:2, refUser:3, name:C} │
│...   │...   │...   │ ...     │ ...                          │
└──────┴──────┴──────┴─────────┴──────────────────────────────┘

Wallet balances:
┌────┬─────────────┐
│uid │ balance     │
├────┼─────────────┤
│ 1  │ 20.00 (refs)│
│ 2  │ 0 (no refs) │
│ 3  │ 0 (no refs) │
└────┴─────────────┘
```

## Service Layer Architecture

```
ReferralService Functions:
│
├── generateReferralCode(user)
│   └─ Generates 8-char unique code
│       └─ Stores in user.referral_code
│
├── processReferral(newUser, code)
│   ├─ Validates referral code
│   ├─ Creates Referral record
│   ├─ Gets reward amount from settings
│   ├─ Credits referrer's wallet
│   ├─ Updates user.referred_by
│   └─ Returns: true/false
│
├── getReferralRewardAmount()
│   └─ Fetches from general_settings
│       └─ Returns: float amount
│
├── getReferralStats(user)
│   ├─ Counts total referrals
│   ├─ Counts completed referrals
│   ├─ Sums reward amounts
│   └─ Returns: {stats}
│
└── getReferredUsers(user, limit, offset)
    ├─ Queries referrals table
    ├─ Joins with users table
    ├─ Returns: [users] paginated
    └─ Returns: {id, name, email, mobile, reward, status, date}


Used by: GuestController & UserController
Integrated with: User Model, Referral Model, Wallet Service
```

---

**System Status:** ✅ Production Ready  
**Last Updated:** February 16, 2026  
**Architecture Version:** 1.0
