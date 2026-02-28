<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Mail\User_Password_Reset_Mail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasPermissions;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Database\Eloquent\Casts\Attribute;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes, HasPermissions, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $guarded = [];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [];

    protected function notification(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value === 'yes' ? 1 : 0,
            set: fn ($value) => $value ? 'yes' : 'no'
        );
    }

    public function setPasswordAttribute($password)
    {
        $this->attributes['password'] = Hash::make($password);
    }

    public function getUserTypeLabelAttribute()
    {
        return match ($this->user_type) {
            1 => 'Free',
            2 => 'Community',
            3 => 'Business',
            default => 'Free',
        };
    }

    public function createCustomToken($name = 'API Token', $length = 60)
    {
        // Generate a random token string
        $token = bin2hex(random_bytes($length / 2));

        // Store the token in the database (this is optional, depending on your needs)
        $this->tokens()->create([
            'name' => $name,
            'token' => hash('sha256', $token),
            'abilities' => json_encode(['*']),
        ]);

        return $token; // Return the plain token
    }

    public function scopeDetails($query)
    {
        return $query->select([
            'id','first_name','last_name','nickname','email','country_code','mobile','profile_image','bod','city','notification',
            'created_at','gender','national_id_number','latitude','longitude','address_line_1','address_line_2','country',
            'linkedln_url','facebook_url','instagram_url','twitter_url','other_url','user_type','profile_steps','profile_status',
            'language','unique_id',
        ]);
    }

    public function scopeList($query)
    {
        return $query->select(['id', 'first_name', 'last_name', 'nickname', 'country_code', 'mobile', 'profile_image','unique_id','wallet']);
    }

    public function getNameAttribute($val)
    {
        return $val ?? '';
    }

    public function scopeType($query)
    {
        return $query->where('type', 'user');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function getProfileImageAttribute($val)
    {
        return checkFileExist($val, 'no_user_image');
    }

    public function devices()
    {
        return $this->hasMany(Device::class);
    }

    public function messagesAsSender()
    {
        return $this->hasMany(Chat::class, 'sender_id');
    }

    public function messagesAsReceiver()
    {
        return $this->hasMany(Chat::class, 'receiver_id');
    }

    public static function AddTokenToUser()
    {
        $user = Auth::user();
        $device_id = request('device_id');

        // Not Allow multi device login
        Device::where('user_id', $user->id)->delete();
        Device::where('device_id', $device_id)->delete();

        $user->devices()->updateOrCreate(
            ['device_id' => $device_id], // Search for this device_id
            [
                'device_token' => request('device_token'),
                'type' => request('device_type'),
                'app_type' => request('app_type') ?? 'user',
                'os' => request('os') ?? '',
                'version' => request('version') ?? '',
                'time_zone' => request('time_zone') ?? '',
                'language' => request('language') ?? '',
            ]
        );
    }

    public static function passwordReset($email = "", $flash = true)
    {
        $user = User::where('email', $email)->first();

        // Check if user exists
        if (!$user) {
            $message = __('api.error_email_not_exits');
            return self::handleFlashOrReturn($flash, $message, false);
        }

        // Check if user account is active
        if ($user->status !== "active") {
            $message = __('api.error_account_disabled');
            return self::handleFlashOrReturn($flash, $message, false);
        }

        // Generate reset token and send email
        $user->update([
            'reset_token' => genUniqueStr('users', 'reset_token', 30, '', true)
        ]);
        Mail::to($user->email)->send(new User_Password_Reset_Mail($user));

        $message = __('api.success_email_sent');
        return self::handleFlashOrReturn($flash, $message, true);
    }

    private static function handleFlashOrReturn($flash, $message, $status)
    {
        if ($flash) {
            $status ? flash_session('success', $message) : flash_session('error', $message);
        } else {
            return ['status' => $status, 'message' => $message];
        }
    }

    public function userInterests()
    {
        return $this->hasMany(UserInterest::class);
    }

    public function carts()
    {
        return $this->hasMany(Cart::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function bids()
    {
        return $this->hasMany(Bid::class);
    }

    // public function wallet()
    // {
    //     return $this->hasOne(Wallet::class);
    // }

    public function social_logins()
    {
        return $this->hasMany(SocialAccount::class);
    }

    public function referrals()
    {
        return $this->hasMany(Referral::class, 'referrer_id');
    }

    public function referredBy()
    {
        return $this->belongsTo(User::class, 'referred_by');
    }
}
