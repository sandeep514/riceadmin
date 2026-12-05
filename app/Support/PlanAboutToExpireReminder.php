<?php

namespace App\Support;

use App\PlanExpiryReminder;
use App\User;
use App\WebUserSubscriptionModel;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class PlanAboutToExpireReminder
{
    public const DAYS = [7, 3, 1];

    public const TIMEZONE = 'Asia/Kolkata';

    public static function portalUrl(): string
    {
        return rtrim((string) env('FRONTEND_URL', 'https://sntcgroup.com'), '/');
    }

    public static function subjectForDays(int $daysLeft, bool $sample = false): string
    {
        $label = $daysLeft === 1 ? '1 day' : $daysLeft.' days';
        $subject = 'Your SNTC subscription is set to expire in '.$label;

        return $sample ? '[SAMPLE] '.$subject : $subject;
    }

    public static function queueMail(string $email, string $name, int $daysLeft, bool $sample = false): bool
    {
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $daysLeft = max(1, $daysLeft);

        return QueuedMail::send(
            'mail.planAboutToExpireReminder',
            [
                'userName' => $name !== '' ? $name : 'User',
                'daysLeft' => $daysLeft,
                'portalUrl' => self::portalUrl(),
            ],
            $email,
            self::subjectForDays($daysLeft, $sample),
            'info@sntcgroup.com',
            'Team SNTC',
            $sample ? 'SNTC Info' : ($name !== '' ? $name : 'User')
        );
    }

    /**
     * Send due 7/3/1-day reminders for today (IST). Skips already-sent user+days+expiry.
     *
     * @return array{emailed:int, skipped:int, by_days:array<int,int>}
     */
    public static function sendDueReminders(?Carbon $today = null): array
    {
        $today = ($today ?? Carbon::now(self::TIMEZONE))->copy()->startOfDay();
        $result = [
            'emailed' => 0,
            'skipped' => 0,
            'by_days' => [7 => 0, 3 => 0, 1 => 0],
        ];

        foreach (self::DAYS as $daysLeft) {
            $expiryDate = $today->copy()->addDays($daysLeft)->format('Y-m-d');
            $recipients = self::usersExpiringOn($expiryDate);

            foreach ($recipients as $user) {
                $email = trim((string) ($user->email ?? ''));
                $name = trim((string) ($user->name ?? '')) ?: 'User';

                if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $result['skipped']++;
                    continue;
                }

                if (self::alreadySent((int) $user->id, $daysLeft, $expiryDate)) {
                    $result['skipped']++;
                    continue;
                }

                if (! self::queueMail($email, $name, $daysLeft, false)) {
                    $result['skipped']++;
                    continue;
                }

                self::recordSent((int) $user->id, $daysLeft, $expiryDate, $email, $today->format('Y-m-d'));
                $result['emailed']++;
                $result['by_days'][$daysLeft]++;
            }
        }

        return $result;
    }

    /**
     * @return Collection<int, User>
     */
    public static function usersExpiringOn(string $expiryDate): Collection
    {
        $latestSub = WebUserSubscriptionModel::query()
            ->select('user_id', DB::raw('MAX(period_end) as period_end'))
            ->groupBy('user_id');

        return User::query()
            ->leftJoinSub($latestSub, 'wus', function ($join) {
                $join->on('users.id', '=', 'wus.user_id');
            })
            ->whereIn('users.userType', [1, 2])
            ->whereRaw('COALESCE(wus.period_end, users.expired_on) IS NOT NULL')
            ->whereRaw('DATE(COALESCE(wus.period_end, users.expired_on)) = ?', [$expiryDate])
            ->whereNotNull('users.email')
            ->where('users.email', '!=', '')
            ->orderBy('users.id')
            ->get(['users.id', 'users.name', 'users.email']);
    }

    public static function countDueToday(?Carbon $today = null): array
    {
        $today = ($today ?? Carbon::now(self::TIMEZONE))->copy()->startOfDay();
        $counts = [];
        foreach (self::DAYS as $daysLeft) {
            $expiryDate = $today->copy()->addDays($daysLeft)->format('Y-m-d');
            $counts[$daysLeft] = self::usersExpiringOn($expiryDate)->count();
        }

        return $counts;
    }

    private static function alreadySent(int $userId, int $daysBefore, string $expiryDate): bool
    {
        if (! Schema::hasTable('plan_expiry_reminders')) {
            return false;
        }

        return PlanExpiryReminder::query()
            ->where('user_id', $userId)
            ->where('days_before', $daysBefore)
            ->whereDate('expiry_date', $expiryDate)
            ->exists();
    }

    private static function recordSent(
        int $userId,
        int $daysBefore,
        string $expiryDate,
        string $email,
        string $sentOn
    ): void {
        if (! Schema::hasTable('plan_expiry_reminders')) {
            Log::warning('plan_expiry_reminders table missing; reminder sent without log row', [
                'user_id' => $userId,
                'days_before' => $daysBefore,
                'expiry_date' => $expiryDate,
            ]);

            return;
        }

        PlanExpiryReminder::query()->updateOrCreate(
            [
                'user_id' => $userId,
                'days_before' => $daysBefore,
                'expiry_date' => $expiryDate,
            ],
            [
                'sent_on' => $sentOn,
                'email' => $email,
            ]
        );
    }
}
