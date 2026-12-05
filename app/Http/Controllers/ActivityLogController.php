<?php

namespace App\Http\Controllers;

use App\Category;
use App\PlanPageVisit;
use App\ProfileReminderCampaign;
use App\Role;
use App\Support\PlanAboutToExpireReminder;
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
            $users = $this->planPageUsersQuery($period, $source)
                ->with($this->userListRelations())
                ->orderByDesc('ppv.last_visited_at')
                ->select('users.*', 'ppv.last_visited_at', 'ppv.visit_count')
                ->limit(2000)
                ->get();
        }

        $withEmailCount = $users->filter(fn ($u) => filled($u->email))->count();
        $periods = self::PERIOD_OPTIONS;
        $sources = self::SOURCE_OPTIONS;

        return view('activity_logs.plan_page', compact(
            'users',
            'period',
            'periods',
            'source',
            'sources',
            'from',
            'withEmailCount'
        ));
    }

    /**
     * Queue activate-free-trial reminders to plan-page users (no trial/paid yet).
     */
    public function sendPlanPageTrialReminders(Request $request)
    {
        $period = $this->normalizePeriod($request->input('period', '15d'));
        $source = $this->normalizeSource($request->input('source', 'all'));

        $emailed = 0;
        if (Schema::hasTable('plan_page_visits')) {
            $recipients = $this->planPageUsersQuery($period, $source)
                ->whereNotNull('users.email')
                ->where('users.email', '!=', '')
                ->orderBy('users.id')
                ->get(['users.id', 'users.name', 'users.email']);

            foreach ($recipients as $user) {
                if ($this->queueActivateFreeTrialMail(
                    trim((string) $user->email),
                    trim((string) ($user->name ?? '')) ?: 'User',
                    false
                )) {
                    $emailed++;
                }
            }
        }

        Session::flash('success', 'Success|Activate free-trial reminder queued for '.$emailed.' user(s).');

        return redirect()->route('activity.plan-page', [
            'period' => $period,
            'source' => $source,
        ]);
    }

    /**
     * Queue one sample activate-free-trial reminder to info@sntcgroup.com.
     */
    public function sendPlanPageTrialReminderSample(Request $request)
    {
        $sampleTo = 'info@sntcgroup.com';
        $queued = $this->queueActivateFreeTrialMail($sampleTo, 'Sample User', true);

        if ($queued) {
            Session::flash('success', 'Success|Sample activate free-trial reminder queued to '.$sampleTo.'.');
        } else {
            Session::flash('error', 'Error|Could not queue sample activate free-trial reminder to '.$sampleTo.'.');
        }

        return redirect()->route('activity.plan-page', $request->only(['period', 'source']));
    }

    private function queueActivateFreeTrialMail(string $email, string $name, bool $sample): bool
    {
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $subject = 'Activate Your Free Trial – Explore the SNTC Rice Sourcing Platform';
        if ($sample) {
            $subject = '[SAMPLE] '.$subject;
        }

        return QueuedMail::send(
            'mail.activateFreeTrialReminder',
            [
                'userName' => $name,
                'portalUrl' => rtrim((string) env('FRONTEND_URL', 'https://sntcgroup.com'), '/'),
            ],
            $email,
            $subject,
            'info@sntcgroup.com',
            'Team SNTC',
            $sample ? 'SNTC Info' : $name
        );
    }

    private function planPageUsersQuery(string $period, string $source): Builder
    {
        $from = $this->periodStart($period);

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

        return $query;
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
        if (! in_array($window, [1, 3, 7, 15, 30], true)) {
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

        $totalCount = (clone $query)->count();
        $withEmailCount = (clone $query)
            ->whereNotNull('users.email')
            ->where('users.email', '!=', '')
            ->count();

        $dueReminderCounts = [];
        if ($tab === 'about') {
            $dueReminderCounts = PlanAboutToExpireReminder::countDueToday($today);
        }

        $users = $query
            ->with($this->userListRelations())
            ->limit(2000)
            ->get();

        $sources = self::SOURCE_OPTIONS;
        $windows = [
            1 => 'Next 1 day',
            3 => 'Next 3 days',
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
            'formRoute',
            'totalCount',
            'withEmailCount',
            'dueReminderCounts'
        ));
    }

    /**
     * Queue one sample about-to-expire reminder (7/3/1 days) to info@sntcgroup.com.
     */
    public function sendAboutToExpireReminderSample(Request $request)
    {
        $daysLeft = (int) $request->input('days', 7);
        if (! in_array($daysLeft, PlanAboutToExpireReminder::DAYS, true)) {
            $daysLeft = 7;
        }

        $sampleTo = 'info@sntcgroup.com';
        $queued = PlanAboutToExpireReminder::queueMail($sampleTo, 'Sample User', $daysLeft, true);

        if ($queued) {
            Session::flash(
                'success',
                'Success|Sample '.$daysLeft.'-day about-to-expire reminder queued to '.$sampleTo.'.'
            );
        } else {
            Session::flash('error', 'Error|Could not queue sample about-to-expire reminder to '.$sampleTo.'.');
        }

        return redirect()->route('activity.about-to-expire-users', $request->only(['source', 'window']));
    }

    /**
     * Manually run today's 7/3/1-day about-to-expire reminder job.
     */
    public function runAboutToExpireReminders(Request $request)
    {
        $result = PlanAboutToExpireReminder::sendDueReminders();

        Session::flash(
            'success',
            'Success|About-to-expire reminders queued: '.$result['emailed']
            .' (7d: '.$result['by_days'][7]
            .', 3d: '.$result['by_days'][3]
            .', 1d: '.$result['by_days'][1]
            .'; skipped '.$result['skipped'].').'
        );

        return redirect()->route('activity.about-to-expire-users', $request->only(['source', 'window']));
    }

    /**
     * Queue about-to-expire reminder to users in the selected source + window (admin send).
     */
    public function sendAboutToExpireReminders(Request $request)
    {
        $source = $this->normalizeSource($request->input('source', 'all'));
        $window = (int) $request->input('window', 15);
        if (! in_array($window, [1, 3, 7, 15, 30], true)) {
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
                'users.id',
                'users.name',
                'users.email',
                DB::raw('COALESCE(wus.period_end, users.expired_on) as effective_expiry')
            )
            ->whereRaw('COALESCE(wus.period_end, users.expired_on) IS NOT NULL')
            ->whereRaw('DATE(COALESCE(wus.period_end, users.expired_on)) >= ?', [$today->format('Y-m-d')])
            ->whereRaw('DATE(COALESCE(wus.period_end, users.expired_on)) <= ?', [$until->format('Y-m-d')])
            ->whereNotNull('users.email')
            ->where('users.email', '!=', '');

        $this->applyClientUserScope($query, $source);

        $recipients = $query->orderBy('users.id')->get();
        $emailed = 0;

        foreach ($recipients as $user) {
            $email = trim((string) $user->email);
            $name = trim((string) ($user->name ?? '')) ?: 'User';
            if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            $expiry = $user->effective_expiry
                ? Carbon::parse($user->effective_expiry, 'Asia/Kolkata')->startOfDay()
                : null;
            $daysLeft = $expiry ? max(1, (int) $today->diffInDays($expiry, false)) : 7;

            if (PlanAboutToExpireReminder::queueMail($email, $name, $daysLeft, false)) {
                $emailed++;
            }
        }

        Session::flash(
            'success',
            'Success|About-to-expire reminder queued for '.$emailed.' user(s) in next '.$window.' day(s).'
        );

        return redirect()->route('activity.about-to-expire-users', [
            'source' => $source,
            'window' => $window,
        ]);
    }

    /**
     * Queue the expired-plan reminder to subscribed users whose plan has ended.
     */
    public function sendExpiredPlanReminders(Request $request)
    {
        $source = $this->normalizeSource($request->input('source', 'all'));
        $recipients = $this->expiredSubscribedUsersQuery($source)
            ->whereNotNull('users.email')
            ->where('users.email', '!=', '')
            ->orderBy('users.id')
            ->get(['users.id', 'users.name', 'users.email']);

        $emailed = $this->queuePlanExpiredMails($recipients);

        Session::flash(
            'success',
            'Success|Expired-plan reminder queued for '.$emailed.' user(s).'
        );

        return redirect()->route('activity.expired-users', ['source' => $source]);
    }

    /**
     * Queue one sample expired-plan reminder to info@sntcgroup.com.
     */
    public function sendExpiredPlanReminderSample()
    {
        $sampleTo = 'info@sntcgroup.com';
        $queued = $this->queuePlanExpiredMail($sampleTo, 'Sample User', true);

        if ($queued) {
            Session::flash('success', 'Success|Sample expired-plan reminder queued to '.$sampleTo.'.');
        } else {
            Session::flash('error', 'Error|Could not queue sample expired-plan reminder to '.$sampleTo.'.');
        }

        return redirect()->route('activity.expired-users');
    }

    private function queuePlanExpiredMails($recipients): int
    {
        $emailed = 0;
        foreach ($recipients as $user) {
            $email = trim((string) $user->email);
            $name = trim((string) ($user->name ?? '')) ?: 'User';
            if ($this->queuePlanExpiredMail($email, $name, false)) {
                $emailed++;
            }
        }

        return $emailed;
    }

    private function queuePlanExpiredMail(string $email, string $name, bool $sample): bool
    {
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $subject = 'Your SNTC subscription plan has expired';
        if ($sample) {
            $subject = '[SAMPLE] '.$subject;
        }

        return QueuedMail::send(
            'mail.planExpiredReminder',
            [
                'userName' => $name,
                'portalUrl' => rtrim((string) env('FRONTEND_URL', 'https://sntcgroup.com'), '/'),
            ],
            $email,
            $subject,
            'info@sntcgroup.com',
            'Team SNTC',
            $sample ? 'SNTC Info' : $name
        );
    }

    private function expiredSubscribedUsersQuery(string $source): Builder
    {
        $today = Carbon::now('Asia/Kolkata')->startOfDay();

        $latestSub = WebUserSubscriptionModel::query()
            ->select('user_id', DB::raw('MAX(period_end) as period_end'))
            ->groupBy('user_id');

        $query = User::query()
            ->leftJoinSub($latestSub, 'wus', function ($join) {
                $join->on('users.id', '=', 'wus.user_id');
            })
            ->whereRaw('COALESCE(wus.period_end, users.expired_on) IS NOT NULL')
            ->whereRaw('DATE(COALESCE(wus.period_end, users.expired_on)) < ?', [$today->format('Y-m-d')]);

        $this->applyClientUserScope($query, $source);

        return $query;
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
                'Complete your registration with SNTC — 30 days FREE trial',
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
            '[SAMPLE] Complete your registration with SNTC — 30 days FREE trial',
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
     * Trial users log (web trial-only stage + app transaction_id=trial).
     */
    public function trialUsers(Request $request)
    {
        return $this->renderSubscriptionUsersLog($request, 'trial');
    }

    /**
     * Subscribed / paid users log (web non-trial plan + app paid plan markers).
     */
    public function subscribedUsers(Request $request)
    {
        return $this->renderSubscriptionUsersLog($request, 'subscribed');
    }

    /**
     * @param  'trial'|'subscribed'  $listType
     */
    private function renderSubscriptionUsersLog(Request $request, string $listType)
    {
        $source = $this->normalizeSource($request->input('source', 'all'));
        $period = $this->normalizePeriod($request->input('period', '1y'));
        $from = $this->periodStart($period);

        $query = $listType === 'trial'
            ? $this->trialUsersQuery($source)
            : $this->subscribedUsersQuery($source);

        // Limit noise to users who registered or whose latest plan touched this window.
        $query->where(function ($q) use ($from) {
            $q->where('users.created_at', '>=', $from)
                ->orWhereHas('getWebUserSubscription', function ($sub) use ($from) {
                    $sub->where('created_at', '>=', $from)
                        ->orWhere('period_start', '>=', $from->format('Y-m-d'))
                        ->orWhere('period_end', '>=', $from->format('Y-m-d'));
                })
                ->orWhere(function ($app) use ($from) {
                    $app->where('users.userType', 1)
                        ->whereNotNull('users.expired_on')
                        ->where('users.expired_on', '>=', $from->format('Y-m-d'));
                });
        });

        $users = $query
            ->with(array_merge($this->userListRelations(), ['getWebUserSubscription']))
            ->orderByDesc('users.id')
            ->limit(2000)
            ->get();

        $sources = self::SOURCE_OPTIONS;
        $periods = self::PERIOD_OPTIONS;
        $formRoute = $listType === 'trial'
            ? 'activity.trial-users'
            : 'activity.subscribed-users';
        $pageTitle = $listType === 'trial' ? 'Trial Users' : 'Subscribed Users';
        $pageSmall = $listType === 'trial'
            ? 'Users currently on trial (no paid plan)'
            : 'Users with a paid / non-trial subscription';

        return view('activity_logs.subscription_users', compact(
            'users',
            'listType',
            'source',
            'sources',
            'period',
            'periods',
            'from',
            'formRoute',
            'pageTitle',
            'pageSmall'
        ));
    }

    private function trialUsersQuery(string $source): Builder
    {
        $query = User::query();
        $this->applyClientUserScope($query, $source);

        $query->where(function ($outer) {
            $outer->where(function ($web) {
                // Same as Web Users onboarding stage "trial".
                $web->where('userType', 2)
                    ->whereHas('getWebUserSubscription', function ($q) {
                        $q->where('subscription_type', 'trial');
                    })
                    ->whereDoesntHave('getWebUserSubscription', function ($q) {
                        $q->where(function ($inner) {
                            $inner->whereNull('subscription_type')
                                ->orWhere('subscription_type', '')
                                ->orWhere('subscription_type', '!=', 'trial');
                        });
                    });
            })->orWhere(function ($app) {
                $app->where('userType', 1)
                    ->where('transaction_id', 'trial');
            });
        });

        return $query;
    }

    private function subscribedUsersQuery(string $source): Builder
    {
        $query = User::query();
        $this->applyClientUserScope($query, $source);

        $query->where(function ($outer) {
            $outer->where(function ($web) {
                // Same as Web Users onboarding stage "paid".
                $web->where('userType', 2)
                    ->whereHas('getWebUserSubscription', function ($q) {
                        $q->where(function ($inner) {
                            $inner->whereNull('subscription_type')
                                ->orWhere('subscription_type', '')
                                ->orWhere('subscription_type', '!=', 'trial');
                        });
                    });
            })->orWhere(function ($app) {
                $app->where('userType', 1)
                    ->where(function ($q) {
                        $q->whereNotNull('planId')
                            ->where('planId', '!=', '')
                            ->where('planId', '!=', 0);
                    })
                    ->where(function ($q) {
                        $q->whereNull('transaction_id')
                            ->orWhere('transaction_id', '')
                            ->orWhere('transaction_id', '!=', 'trial');
                    });
            });
        });

        return $query;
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
