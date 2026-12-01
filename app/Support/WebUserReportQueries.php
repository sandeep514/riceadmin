<?php

namespace App\Support;

use App\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class WebUserReportQueries
{
    public const TIMEZONE = 'Asia/Kolkata';

    public static function todayStart(): Carbon
    {
        return Carbon::now(self::TIMEZONE)->startOfDay();
    }

    public static function todayEnd(): Carbon
    {
        return Carbon::now(self::TIMEZONE)->endOfDay();
    }

    /**
     * Web users registered today (IST).
     */
    public static function todayRegistered(): Builder
    {
        return User::query()
            ->where('user_from', 'web')
            ->where('created_at', '>=', self::todayStart())
            ->where('created_at', '<=', self::todayEnd())
            ->orderByDesc('id');
    }

    /**
     * Web users awaiting admin activation (not rejected/deactivated).
     */
    public static function pendingApproval(): Builder
    {
        return User::query()
            ->where('user_from', 'web')
            ->where(function ($a) {
                $a->whereNull('is_active_by_admin')->orWhere('is_active_by_admin', 0);
            })
            ->where(function ($d) {
                $d->whereNull('is_deactivated')->orWhere('is_deactivated', 0);
            })
            ->orderByDesc('id');
    }

    /**
     * OTP-only incomplete profile (no personal/business, docs, or subscription).
     * Matches Web Users onboarding stage "otp" / Activity Logs incomplete profile.
     */
    public static function pendingProfile(): Builder
    {
        return User::query()
            ->where('user_from', 'web')
            ->whereDoesntHave('getWebUserSubscription')
            ->whereDoesntHave('getWebUserAttachment', function ($q) {
                $q->where(function ($outer) {
                    $outer->where(function ($inner) {
                        $inner->whereNotNull('panCard')->where('panCard', '!=', '');
                    })->orWhere(function ($inner) {
                        $inner->whereNotNull('farmer_file')->where('farmer_file', '!=', '');
                    })->orWhere(function ($inner) {
                        $inner->whereNotNull('gst_fssai')->where('gst_fssai', '!=', '');
                    })->orWhere(function ($inner) {
                        $inner->whereNotNull('gstCard')->where('gstCard', '!=', '');
                    })->orWhere(function ($inner) {
                        $inner->whereNotNull('fssaiCard')->where('fssaiCard', '!=', '');
                    });
                });
            })
            ->whereDoesntHave('getWebPersonalDetails')
            ->whereDoesntHave('getWebBusinessDetails')
            ->orderByDesc('id');
    }

    /**
     * Per-day registration counts for the last 30 IST calendar days (inclusive of today).
     *
     * @return Collection<int, array{date: string, count: int}>
     */
    public static function registrationCountsLast30Days(): Collection
    {
        $start = Carbon::now(self::TIMEZONE)->subDays(29)->startOfDay();
        $end = self::todayEnd();

        $raw = User::query()
            ->where('user_from', 'web')
            ->where('created_at', '>=', $start)
            ->where('created_at', '<=', $end)
            ->get(['id', 'created_at']);

        $byDay = [];
        foreach ($raw as $user) {
            if (! $user->created_at) {
                continue;
            }
            $day = Carbon::parse($user->created_at)->timezone(self::TIMEZONE)->format('Y-m-d');
            $byDay[$day] = ($byDay[$day] ?? 0) + 1;
        }

        $rows = collect();
        for ($i = 0; $i < 30; $i++) {
            $day = $start->copy()->addDays($i)->format('Y-m-d');
            $rows->push([
                'date' => $day,
                'count' => (int) ($byDay[$day] ?? 0),
            ]);
        }

        return $rows;
    }

    public static function adminStatus(User $user): string
    {
        if ((int) ($user->is_deactivated ?? 0) === 1) {
            return (int) ($user->is_active_by_admin ?? 0) === 1 ? 'Deactivated' : 'Rejected';
        }

        return (int) ($user->is_active_by_admin ?? 0) === 1 ? 'Active' : 'Pending';
    }

    /**
     * @return array{0: string, 1: string, 2: string, 3: string, 4: string, 5: string, 6: string}
     */
    public static function mapUserRow(User $user): array
    {
        $business = $user->getWebBusinessDetails;
        $phone = $user->phone ?: $user->mobile;

        return [
            (string) $user->id,
            (string) ($user->name ?? ''),
            (string) ($user->email ?? ''),
            (string) ($phone ?? ''),
            $user->created_at
                ? Carbon::parse($user->created_at)->timezone(self::TIMEZONE)->format('Y-m-d H:i:s')
                : '',
            (string) ($business?->getCategoryDetails?->category ?? ''),
            self::adminStatus($user),
        ];
    }

    public static function userListRelations(): array
    {
        return [
            'getWebBusinessDetails' => function ($q) {
                $q->with(['getCategoryDetails']);
            },
        ];
    }
}
