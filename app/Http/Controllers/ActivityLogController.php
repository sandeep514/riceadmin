<?php

namespace App\Http\Controllers;

use App\Category;
use App\PlanPageVisit;
use App\ProfileReminderCampaign;
use App\Role;
use App\Support\QueuedMail;
use App\Support\WebUserReportQueries;
use App\User;
use App\Vendorcategory;
use App\WebUserSubscriptionModel;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;

class ActivityLogController extends Controller
{
    /** @var array<string, string> */
    private const PERIOD_OPTIONS = [
        '15d' => 'Last 15 days',
        '1m' => 'Last 1 month',
        '3m' => 'Last 3 months',
        '6m' => 'Last 6 months',
        '1y' => 'Last 1 year',
    ];

    /** @var array<string, string> */
    private const SOURCE_OPTIONS = [
        'all' => 'Web + App',
        'web' => 'Web only',
        'app' => 'App only',
    ];

    /**
     * Users who recently used the website or mobile app (API activity), not login-only.
     */
    public function lastLoginUsers(Request $request)
    {
        $period = $this->normalizePeriod($request->input('period', '15d'));
        $source = $this->normalizeSource($request->input('source', 'all'));
        $from = $this->periodStart($period);

        $hasActive = Schema::hasColumn('users', 'last_active_at');
        $hasLogin = Schema::hasColumn('users', 'last_login_at');
        $activityColumn = $hasActive ? 'last_active_at' : ($hasLogin ? 'last_login_at' : null);

        $users = collect();
        if ($activityColumn) {
            $query = User::query()
                ->whereNotNull($activityColumn)
                ->where($activityColumn, '>=', $from);

            $this->applyClientUserScope($query, $source);

            $users = $query
                ->with($this->userListRelations())
                ->orderByDesc($activityColumn)
                ->limit(2000)
                ->get();
        }

        $periods = self::PERIOD_OPTIONS;
        $sources = self::SOURCE_OPTIONS;

        return view('activity_logs.last_login', compact(
            'users',
            'period',
            'periods',
            'source',
            'sources',
            'from',
            'activityColumn'
        ));
    }

    /**
     * Users who opened the plan page but never bought or activated trial
     * (web subscriptions + app planId / transaction / trial).
     */
    public function planPageUsers(Request $request)
    {
        $period = $this->normalizePeriod($request->input('period', '15d'));
        $source = $this->normalizeSource($request->input('source', 'all'));
        $from = $this->periodStart($period);

        $users = collect();
        if (Schema::hasTable('plan_page_visits')) {
            $latestVisit = PlanPageVisit::query()
                ->select(
                    'user_id',
                    DB::raw('MAX(visited_at) as last_visited_at'),
                    DB::raw('COUNT(*) as visit_count')
                )
                ->where('visited_at', '>=', $from)
                ->groupBy('user_id');

            $subscribedWebIds = WebUserSubscriptionModel::query()
                ->select('user_id')
                ->distinct();

            $query = User::query()
                ->joinSub($latestVisit, 'ppv', function ($join) {
                    $join->on('users.id', '=', 'ppv.user_id');
                })
                // No web subscription AND no app plan/trial markers.
                ->whereNotIn('users.id', $subscribedWebIds)
                ->where(function ($q) {
                    $q->whereNull('users.planId')
                        ->orWhere('users.planId', '')
                        ->orWhere('users.planId', 0);
                })
                ->where(function ($q) {
                    $q->whereNull('users.transaction_id')
                        ->orWhere('users.transaction_id', '');
                })
                ->whereNull('users.expired_on');

            $this->applyClientUserScope($query, $source);

            $users = $query
                ->with($this->userListRelations())
                ->orderByDesc('ppv.last_visited_at')
                ->select('users.*', 'ppv.last_visited_at', 'ppv.visit_count')
                ->limit(2000)
                ->get();
        }

        $periods = self::PERIOD_OPTIONS;
        $sources = self::SOURCE_OPTIONS;

        return view('activity_logs.plan_page', compact(
            'users',
            'period',
            'periods',
            'source',
            'sources',
            'from'
        ));
    }

    /**
     * Subscribed users whose plan expires soon (web period_end / app expired_on).
     */
    public function aboutToExpireUsers(Request $request)
    {
        return $this->renderExpiryUsersLog($request, 'about');
    }

    /**
     * Subscribed users whose plan has already expired.
     */
    public function expiredUsers(Request $request)
    {
        return $this->renderExpiryUsersLog($request, 'expired');
    }

    /**
     * Legacy combined page → about-to-expire (tabs replaced by two sidebar logs).
     */
    public function expiringUsers(Request $request)
    {
        $tab = strtolower(trim((string) $request->input('tab', 'about')));
        if ($tab === 'expired') {
            return redirect()->route('activity.expired-users', $request->only(['source', 'window']));
        }

        return redirect()->route('activity.about-to-expire-users', $request->only(['source', 'window']));
    }

    /**
     * @param  'about'|'expired'  $tab
     */
    private function renderExpiryUsersLog(Request $request, string $tab)
    {
        $source = $this->normalizeSource($request->input('source', 'all'));
        $window = (int) $request->input('window', 15);
        if (! in_array($window, [7, 15, 30], true)) {
            $window = 15;
        }

        $today = Carbon::now('Asia/Kolkata')->startOfDay();
        $until = $today->copy()->addDays($window)->endOfDay();

        $latestSub = WebUserSubscriptionModel::query()
            ->select('user_id', DB::raw('MAX(period_end) as period_end'))
            ->groupBy('user_id');

        $query = User::query()
            ->leftJoinSub($latestSub, 'wus', function ($join) {
                $join->on('users.id', '=', 'wus.user_id');
            })
            ->select(
                'users.*',
                'wus.period_end as subscription_period_end',
                DB::raw('COALESCE(wus.period_end, users.expired_on) as effective_expiry')
            )
            ->whereRaw('COALESCE(wus.period_end, users.expired_on) IS NOT NULL');

        $this->applyClientUserScope($query, $source);

        if ($tab === 'expired') {
            $query->whereRaw('DATE(COALESCE(wus.period_end, users.expired_on)) < ?', [$today->format('Y-m-d')])
                ->orderByRaw('DATE(COALESCE(wus.period_end, users.expired_on)) DESC');
        } else {
            $query->whereRaw('DATE(COALESCE(wus.period_end, users.expired_on)) >= ?', [$today->format('Y-m-d')])
                ->whereRaw('DATE(COALESCE(wus.period_end, users.expired_on)) <= ?', [$until->format('Y-m-d')])
                ->orderByRaw('DATE(COALESCE(wus.period_end, users.expired_on)) ASC');
        }

        $users = $query
            ->with($this->userListRelations())
            ->limit(2000)
            ->get();

        $sources = self::SOURCE_OPTIONS;
        $windows = [
            7 => 'Next 7 days',
            15 => 'Next 15 days',
            30 => 'Next 30 days',
        ];
        $formRoute = $tab === 'expired'
            ? 'activity.expired-users'
            : 'activity.about-to-expire-users';

        return view('activity_logs.expiring_users', compact(
            'users',
            'tab',
            'source',
            'sources',
            'window',
            'windows',
            'today',
            'until',
            'formRoute'
        ));
    }

    /**
     * Incomplete web profile users (OTP login only) + last complete-profile reminder.
     */
    public function incompleteProfileUsers(Request $request)
    {
        $incompleteQuery = $this->incompleteWebProfileQuery();
        $incompleteCount = (clone $incompleteQuery)->count();
        $withEmailCount = (clone $incompleteQuery)
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->count();

        $lastCampaign = ProfileReminderCampaign::latestCampaign();
        $lastSentAt = $lastCampaign?->sent_at
            ? Carbon::parse($lastCampaign->sent_at)->timezone('Asia/Kolkata')
            : null;

        $sampleUsers = (clone $incompleteQuery)
            ->with($this->userListRelations())
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        return view('activity_logs.incomplete_profile', compact(
            'incompleteCount',
            'withEmailCount',
            'lastCampaign',
            'lastSentAt',
            'sampleUsers'
        ));
    }

    /**
     * Queue complete-profile reminder emails to incomplete web users who have an email.
     */
    public function resendIncompleteProfileReminders(Request $request)
    {
        $incompleteQuery = $this->incompleteWebProfileQuery();
        $incompleteCount = (clone $incompleteQuery)->count();

        $recipients = (clone $incompleteQuery)
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->orderBy('id')
            ->get(['id', 'name', 'email']);

        $portalUrl = rtrim((string) env('FRONTEND_URL', 'https://sntcgroup.com'), '/');
        $emailed = 0;

        foreach ($recipients as $user) {
            $email = trim((string) $user->email);
            if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            $name = trim((string) ($user->name ?? '')) ?: 'User';
            $queued = QueuedMail::send(
                'mail.completeProfileReminder',
                [
                    'userName' => $name,
                    'portalUrl' => $portalUrl,
                ],
                $email,
                'Complete your SNTC profile',
                'info@sntcgroup.com',
                'SNTC Team - India',
                $name
            );

            if ($queued) {
                $emailed++;
            }
        }

        $skippedNoEmail = max(0, $incompleteCount - $emailed);

        ProfileReminderCampaign::create([
            'sent_at' => Carbon::now('Asia/Kolkata'),
            'incomplete_count' => $incompleteCount,
            'emailed_count' => $emailed,
            'skipped_no_email' => $skippedNoEmail,
            'sent_by' => auth()->id(),
        ]);

        Session::flash(
            'success',
            'Success|Complete-profile reminder queued for '.$emailed.' user(s)'
            .($skippedNoEmail > 0 ? ' ('.$skippedNoEmail.' skipped — no/invalid email).' : '.')
        );

        return redirect()->route('activity.incomplete-profile-users');
    }

    /**
     * Queue one sample complete-profile reminder to info@sntcgroup.com (preview only).
     */
    public function sendIncompleteProfileReminderSample(Request $request)
    {
        $portalUrl = rtrim((string) env('FRONTEND_URL', 'https://sntcgroup.com'), '/');
        $sampleTo = 'info@sntcgroup.com';

        $queued = QueuedMail::send(
            'mail.completeProfileReminder',
            [
                'userName' => 'Sample User',
                'portalUrl' => $portalUrl,
            ],
            $sampleTo,
            '[SAMPLE] Complete your SNTC profile',
            'info@sntcgroup.com',
            'SNTC Team - India',
            'SNTC Info'
        );

        if ($queued) {
            Session::flash('success', 'Success|Sample complete-profile reminder queued to '.$sampleTo.'.');
        } else {
            Session::flash('error', 'Error|Could not queue sample reminder to '.$sampleTo.'.');
        }

        return redirect()->route('activity.incomplete-profile-users');
    }

    /**
     * Web users who only completed OTP login (no personal/business profile, docs, or subscription).
     * Matches Web Users onboarding stage "otp".
     */
    private function incompleteWebProfileQuery(): Builder
    {
        return WebUserReportQueries::pendingProfile();
    }

    public function newUsers(Request $request)
    {
        $from = trim((string) $request->input('from'));
        $to = trim((string) $request->input('to'));
        $roleId = $request->input('role');
        $categoryId = $request->input('category');
        $source = $this->normalizeSource($request->input('source', 'all'));

        if ($from === '' && $to === '') {
            $from = Carbon::now('Asia/Kolkata')->subDays(15)->format('Y-m-d');
            $to = Carbon::now('Asia/Kolkata')->format('Y-m-d');
        }

        $query = User::query();
        $this->applyClientUserScope($query, $source);
        $query->with($this->userListRelations())->orderByDesc('id');

        if ($from !== '') {
            $query->where('created_at', '>=', Carbon::parse($from, 'Asia/Kolkata')->startOfDay());
        }
        if ($to !== '') {
            $query->where('created_at', '<=', Carbon::parse($to, 'Asia/Kolkata')->endOfDay());
        }
        if ($roleId !== null && $roleId !== '') {
            $rid = (int) $roleId;
            $query->where(function ($q) use ($rid) {
                $q->where('role', $rid)->orWhere('usd_role', $rid);
            });
        }
        if ($categoryId !== null && $categoryId !== '') {
            $cid = (int) $categoryId;
            $query->where(function ($q) use ($cid) {
                $q->whereHas('getWebBusinessDetails', function ($bq) use ($cid) {
                    $bq->where('selected_category', $cid);
                })->orWhere('bagCategory', $cid);
            });
        }

        $users = $query->limit(2000)->get();

        $roles = Role::query()
            ->where(function ($q) {
                $q->whereRaw('LOWER(TRIM(type)) = ?', ['web'])
                    ->orWhereRaw('LOWER(TRIM(type)) = ?', ['app'])
                    ->orWhereNull('type')
                    ->orWhere('type', '');
            })
            ->orderBy('role_name')
            ->get(['id', 'role_name', 'type']);

        $categories = Category::query()
            ->where(function ($q) {
                $q->where('status', 1)->orWhereNull('status');
            })
            ->orderBy('category')
            ->get(['id', 'category']);

        // App bag categories (vendorcategory uses `name`).
        $bagCategories = Vendorcategory::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        $sources = self::SOURCE_OPTIONS;

        return view('activity_logs.new_users', compact(
            'users',
            'from',
            'to',
            'roleId',
            'categoryId',
            'roles',
            'categories',
            'bagCategories',
            'source',
            'sources'
        ));
    }

    /**
     * Portal / app clients only (exclude admin panel accounts).
     */
    private function applyClientUserScope(Builder $query, string $source): void
    {
        $query->whereIn('userType', [1, 2]);

        if ($source === 'web') {
            $query->where('userType', 2);
        } elseif ($source === 'app') {
            $query->where('userType', 1);
        }
    }

    private function userListRelations(): array
    {
        return [
            'role_rel',
            'role_rel_usd',
            // vendorcategory column is `name` (not category)
            'bagVendor',
            'getWebBusinessDetails' => function ($q) {
                $q->with(['getCategoryDetails']);
            },
        ];
    }

    private function normalizePeriod(?string $period): string
    {
        $period = strtolower(trim((string) $period));

        return array_key_exists($period, self::PERIOD_OPTIONS) ? $period : '15d';
    }

    private function normalizeSource(?string $source): string
    {
        $source = strtolower(trim((string) $source));

        return array_key_exists($source, self::SOURCE_OPTIONS) ? $source : 'all';
    }

    private function periodStart(string $period): Carbon
    {
        $now = Carbon::now('Asia/Kolkata');

        return match ($period) {
            '1m' => $now->copy()->subMonth()->startOfDay(),
            '3m' => $now->copy()->subMonths(3)->startOfDay(),
            '6m' => $now->copy()->subMonths(6)->startOfDay(),
            '1y' => $now->copy()->subYear()->startOfDay(),
            default => $now->copy()->subDays(15)->startOfDay(),
        };
    }
}
