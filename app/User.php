<?php

namespace App;

use App\Support\ClientPlatform;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

class User extends Authenticatable
{
    use Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'country',
        'zip_code',
        'import_port',
        'contact_person_name',
        'address',
        'phone',
        'mobile',
        'gst_no',
        'city',
        'api_token',
        'mobile_api_token',
        'session_version',
        'user_token',
        'state',
        'companyname',
        'role',
        'usd_role',
        'bagCategory',
        'message',
        'otp',
        'status',
        'has_validation',
        'is_viewed_by_admin',
        'expired_on',
        'is_usd_active',
        'is_INR_active',
        'is_active_by_admin',
        'is_deactivated',
        'transaction_id',
        'planId',
        'user_from',
        'userType',
        'can_edit_by_admin',
        'stripe_customer_id',
        'stripe_payment_method',
        'last_login_at',
        'last_login_platform',
        'last_active_at',
        'last_active_platform',
    ];

    public function routeNotificationForFcm()
    {
        return $this->user_token;
    }

    /** Admin accounts share the users table and must never open a portal session. */
    public const ADMIN_ROLE = 2;

    /** Legacy Ionic app customer. */
    public const APP_USER_TYPE = 1;

    /** Web portal customer. */
    public const PORTAL_USER_TYPE = 2;

    /**
     * App and portal customers share one row. Admin role is excluded by the caller when needed.
     */
    public function scopeCustomerAccount($query)
    {
        return $query->whereIn($this->getTable().'.userType', [self::APP_USER_TYPE, self::PORTAL_USER_TYPE]);
    }

    public function usesAppSession(): bool
    {
        return in_array((int) ($this->userType ?? 0), [self::APP_USER_TYPE, self::PORTAL_USER_TYPE], true);
    }

    /**
     * Portal login stores the web user type and marks the account as web.
     */
    public function markAsPortalUserType(): void
    {
        $changed = false;

        if ((int) ($this->userType ?? 0) !== self::PORTAL_USER_TYPE) {
            $this->userType = self::PORTAL_USER_TYPE;
            $changed = true;
        }

        if (strtolower(trim((string) ($this->user_from ?? ''))) !== 'web') {
            $this->user_from = 'web';
            $changed = true;
        }

        if ($changed) {
            $this->save();
        }
    }

    public function canUsePortal(): bool
    {
        return (int) ($this->role ?? 0) !== self::ADMIN_ROLE;
    }

    public function scopePortalAccount($query)
    {
        $hasRole = app()->runningUnitTests()
            ? Schema::hasColumn($this->getTable(), 'role')
            : self::usersTableHasColumn('role');

        if (! $hasRole) {
            return $query;
        }

        return $query->where(function ($q) {
            $q->whereNull('role')->orWhere('role', '!=', self::ADMIN_ROLE);
        });
    }

    /**
     * Find portal user by platform-scoped API token.
     * When $platform is web|mobile, matches only that column (same-platform sessions).
     * When $platform is null, matches either column (legacy / unknown callers).
     * Sets transient attribute auth_platform = web|mobile when matched.
     *
     * @param  ClientPlatform::WEB|ClientPlatform::MOBILE|null  $platform
     */
    public static function findByPortalApiToken(string $token, ?callable $scope = null, ?string $platform = null): ?self
    {
        $query = static::query();

        if ($platform === ClientPlatform::MOBILE || $platform === ClientPlatform::WEB) {
            $column = ClientPlatform::tokenColumn($platform);
            $query->where($column, $token);
        } else {
            $query->where(function ($q) use ($token) {
                $q->where('api_token', $token)
                    ->orWhere('mobile_api_token', $token);
            });
        }

        if ($scope) {
            $scope($query);
        }

        $user = $query->first();
        if (! $user) {
            return null;
        }

        if ($platform === ClientPlatform::MOBILE || $platform === ClientPlatform::WEB) {
            $user->setAttribute('auth_platform', $platform);
        } elseif (hash_equals((string) ($user->mobile_api_token ?? ''), $token) && filled($user->mobile_api_token)) {
            $user->setAttribute('auth_platform', 'mobile');
        } else {
            $user->setAttribute('auth_platform', 'web');
        }

        return $user;
    }

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password',
        'remember_token',
        'api_token',
        'mobile_api_token',
        'otp',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'can_edit_by_admin' => 'integer',
        'is_deactivated' => 'integer',
        'session_version' => 'integer',
        'last_login_at' => 'datetime',
        'last_active_at' => 'datetime',
    ];

    /** Skip DB writes if activity was stamped within this many seconds. */
    private const LAST_ACTIVE_THROTTLE_SECONDS = 300;

    /**
     * Stamp last login for portal / app activity logs.
     */
    public function recordLastLogin(?string $platform = null): void
    {
        if (! self::usersTableHasColumn('last_login_at')) {
            return;
        }

        $now = Carbon::now('Asia/Kolkata');
        $payload = [
            'last_login_at' => $now,
        ];
        if (self::usersTableHasColumn('last_login_platform')) {
            $payload['last_login_platform'] = $platform
                ? strtolower(trim($platform))
                : null;
        }
        if (self::usersTableHasColumn('last_active_at')) {
            $payload['last_active_at'] = $now;
            if (self::usersTableHasColumn('last_active_platform')) {
                $payload['last_active_platform'] = $platform
                    ? strtolower(trim($platform))
                    : null;
            }
        }

        self::where('id', $this->id)->update($payload);
        $this->fill($payload);
    }

    /**
     * Stamp last activity when the user uses the website / mobile app (throttled).
     */
    public function recordLastActivity(?string $platform = null): void
    {
        if (! self::usersTableHasColumn('last_active_at')) {
            // Fallback before migration: reuse last_login_at as activity proxy.
            if (self::usersTableHasColumn('last_login_at')) {
                $this->recordLastLogin($platform);
            }

            return;
        }

        $now = Carbon::now('Asia/Kolkata');
        $previous = $this->last_active_at;
        if ($previous instanceof Carbon
            && $previous->diffInSeconds($now) < self::LAST_ACTIVE_THROTTLE_SECONDS) {
            return;
        }

        $payload = ['last_active_at' => $now];
        if (self::usersTableHasColumn('last_active_platform')) {
            $payload['last_active_platform'] = $platform
                ? strtolower(trim($platform))
                : null;
        }

        self::where('id', $this->id)->update($payload);
        $this->fill($payload);
    }

    /** Cached Schema::hasColumn results — information_schema lookups are slow, never run them per-request. */
    private static array $columnExistsCache = [];

    private static function usersTableHasColumn(string $column): bool
    {
        if (! array_key_exists($column, self::$columnExistsCache)) {
            self::$columnExistsCache[$column] = Schema::hasColumn((new static)->getTable(), $column);
        }

        return self::$columnExistsCache[$column];
    }

    public function isDeactivated(): bool
    {
        if (! self::usersTableHasColumn('is_deactivated')) {
            return false;
        }

        return (int) $this->getAttribute('is_deactivated') === 1;
    }

    /**
     * Admin-approved user who was later deactivated (not pending / unverified status).
     */
    public function isAdminDeactivated(): bool
    {
        return $this->isDeactivated()
            && (int) ($this->getAttribute('is_active_by_admin') ?? 0) === 1;
    }

    /**
     * Rejected / put on hold  (is_deactivated + not admin-approved).
     */
    public function isAdminRejected(): bool
    {
        return $this->isDeactivated()
            && (int) ($this->getAttribute('is_active_by_admin') ?? 0) === 0;
    }

    /**
     * Auth/login block message for deactivated or rejected accounts; null if allowed.
     */
    public function authAccessBlockedMessage(): ?string
    {
        if ($this->isAdminDeactivated()) {
            return 'Your account has been deactivated. Please contact the administrator enquiry@sntcgroup.com for further assistance or to reactivate your account.';
        }

        if ($this->isAdminRejected()) {
            $reason = trim((string) ($this->getAttribute('has_validation') ?: $this->getAttribute('message') ?: ''));
            if ($reason !== '') {
                return 'Your account has been put on hold . Reason: ' . $reason . ' Please contact enquiry@sntcgroup.com for further assistance.';
            }

            return 'Your account has been put on hold . Please contact enquiry@sntcgroup.com for further assistance.';
        }

        return null;
    }

    /**
     * When a request token is already cleared, still surface deactivate/reject messaging
     * if the client sends a user id that matches a blocked account.
     */
    public static function authAccessBlockedMessageForUserId($userId): ?string
    {
        if ($userId === null || $userId === '') {
            return null;
        }

        $user = static::query()->find((int) $userId);

        return $user ? $user->authAccessBlockedMessage() : null;
    }

    /**
     * Hard ban only: admin-approved user later deactivated. Always 403.
     * Rejected/on-hold users (isAdminRejected) are NOT hard-blocked: they must
     * stay logged in so they can re-upload documents after admin rejection.
     */
    public function portalHardBlockedMessage(): ?string
    {
        if ($this->isAdminDeactivated()) {
            return 'Your account has been deactivated. Please contact the administrator enquiry@sntcgroup.com for further assistance or to reactivate your account.';
        }

        return null;
    }

    public static function portalHardBlockedMessageForUserId($userId): ?string
    {
        if ($userId === null || $userId === '') {
            return null;
        }

        $user = static::query()->find((int) $userId);

        return $user ? $user->portalHardBlockedMessage() : null;
    }

    /**
     * Soft hold info for rejected/on-hold users. Frontend shows a banner with
     * hold_message and keeps the user logged in (no logout on this flag).
     *
     * @return array{account_on_hold:bool, hold_message:?string}
     */
    public function portalHoldInfo(): array
    {
        if ($this->isAdminRejected()) {
            return ['account_on_hold' => true, 'hold_message' => $this->authAccessBlockedMessage()];
        }

        return ['account_on_hold' => false, 'hold_message' => null];
    }

    public function role_rel()
    {
        return $this->belongsTo(Role::class, 'role', 'id');
    }

    public function role_rel_usd()
    {
        return $this->belongsTo(Role::class, 'usd_role', 'id');
    }

    public function field_runner_rel()
    {
        return $this->belongsTo(FieldRunner::class, 'id', 'user_id');
    }

    public static function sellers()
    {
        return self::whereRole(4)->pluck('name', 'id');
    }

    public static function buyers()
    {
        return self::whereRole(5)->pluck('name', 'id');
    }

    public function seller_rel()
    {
        return $this->belongsTo(Seller::class, 'id', 'user_id');
    }

    public function buyer_rel()
    {
        return $this->belongsTo(Buyer::class, 'id', 'user_id');
    }
    public function bagVendor()
    {
        return $this->belongsTo(Vendorcategory::class, 'bagCategory', 'id');
    }
    public function getHotDealStatusBySeller()
    {
        return $this->belongsTo(HotDealAccept::class, 'buyer_id', 'id');
    }
    public function getWebPersonalDetails(){
        return $this->belongsTo(WebPersonalDetails::class  , 'id' , 'user_id');
    }
    public function getWebBusinessDetails(){
        return $this->belongsTo(WebBusinessDetails::class  , 'id' , 'user_id');
    }
    public function getWebUserAttachment(){
        return $this->belongsTo(WebUserAttachment::class  , 'id' , 'user_id');
    }
    public function getWebUserSubscription(){
        return $this->hasOne(WebUserSubscriptionModel::class  , 'user_id' , 'id')->orderBy('id' , 'desc');
        // return $this->hasOne(WebUserSubscriptionModel::class  , 'user_id' , 'id')->orderBy('id' , 'desc')->whereDate('period_end' , '>=' , Carbon::now()->format('Y-m-d'));
    }

    public function interestedMaps()
    {
        return $this->hasMany(UserInterestedMap::class, 'user_id');
    }

    /**
     * 1 = user asked SNTC to approve / manage search experience (admin may edit interests).
     * 0 = user manages interests themselves (admin read-only).
     */
    public function allowsAdminInterestManagement(): bool
    {
        if (! self::usersTableHasColumn('can_edit_by_admin')) {
            return false;
        }

        return (int) $this->getAttribute('can_edit_by_admin') === 1;
    }

    public function canEditByAdminFlag(): int
    {
        if (! self::usersTableHasColumn('can_edit_by_admin')) {
            return 0;
        }

        return (int) $this->getAttribute('can_edit_by_admin');
    }
}
