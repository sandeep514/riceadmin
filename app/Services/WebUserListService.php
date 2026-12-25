<?php

namespace App\Services;

use App\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class WebUserListService
{
    public function resolvedSearch($request): ?string
    {
        $search = $request->input('q', '');
        if ($search === '' || $search === null) {
            $raw = $request->input('search', '');
            $search = is_array($raw) ? '' : $raw;
        }
        if (is_array($search)) {
            return null;
        }
        $search = trim((string) $search);
        if ($search === '') {
            return null;
        }

        return mb_substr($search, 0, 100);
    }

    public function normalizeStage($stage): string
    {
        $stage = strtolower(trim((string) $stage));
        if ($stage === 'no_documents') {
            $stage = 'profile';
        }
        if ($stage === 'trial') {
            $stage = 'trial_ongoing';
        }
        $tabs = $this->stageTabs();

        return array_key_exists($stage, $tabs) ? $stage : 'all';
    }

    /**
     * @return array<string, string>
     */
    public function stageTabs(): array
    {
        return [
            'all' => 'All',
            'pending_approval' => 'Pending approval',
            'trial_no_documents' => 'Trial, no documents',
            'otp' => 'OTP login only',
            'profile' => 'Profile completed',
            'documents' => 'Documents uploaded',
            'trial_ongoing' => 'Ongoing trial plan',
            'trial_expired' => 'Expired trial plan',
            'paid' => 'Paid plan',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function stageTabDetails(): array
    {
        return [
            'all' => 'Every web user in the current date and search filters, regardless of onboarding step.',
            'pending_approval' => 'User added personal details, business details, uploaded documents, and started a trial, but admin has not approved them yet.',
            'trial_no_documents' => 'User added personal details and business details and started a trial plan, but has not uploaded any documents.',
            'otp' => 'User logged in with OTP, but has not filled basic or personal details yet.',
            'profile' => 'User filled personal or business details, but has not uploaded any documents (PAN, GST/FSSAI, or farmer file) and has no trial or paid plan.',
            'documents' => 'User uploaded at least one document, but has not started a trial or paid plan.',
            'trial_ongoing' => 'User is currently on a trial plan and has not purchased a paid plan.',
            'trial_expired' => 'User trial plan has expired, and they have not purchased any paid plan.',
            'paid' => 'User purchased a paid subscription.',
        ];
    }

    /**
     * @return array<string, int>
     */
    public function stageCounts(string $from, string $to, ?string $search = null): array
    {
        $counts = ['all' => 0, 'pending_approval' => 0, 'trial_no_documents' => 0, 'otp' => 0, 'profile' => 0, 'documents' => 0, 'trial_ongoing' => 0, 'trial_expired' => 0, 'paid' => 0];
        foreach (array_keys($counts) as $key) {
            $q = $this->baseQuery($from, $to, $search);
            $this->applyStageFilter($q, $key);
            $counts[$key] = (int) $q->count();
        }

        return $counts;
    }

    public function listQuery(string $from, string $to, ?string $search, string $stage)
    {
        $query = $this->baseQuery($from, $to, $search);
        $this->applyStageFilter($query, $stage);
        $query->with([
            'getWebPersonalDetails',
            'getWebUserSubscription',
            'getWebUserAttachment',
            'getWebBusinessDetails' => function ($q) {
                return $q->with(['getCategoryDetails:id,category']);
            },
        ]);

        return $query;
    }

    public function baseQuery(string $from, string $to, ?string $search = null)
    {
        $query = User::query()
            ->where('user_from', 'web')
            ->orderBy('id', 'desc');

        if ($from !== '') {
            $query->where('created_at', '>=', Carbon::parse($from, 'Asia/Kolkata')->startOfDay());
        }
        if ($to !== '') {
            $query->where('created_at', '<=', Carbon::parse($to, 'Asia/Kolkata')->endOfDay());
        }

        $this->applySearchFilter($query, $search);

        return $query;
    }

    public function applySearchFilter($query, ?string $search): void
    {
        if ($search === null || $search === '') {
            return;
        }

        $like = '%'.$search.'%';
        $query->where(function ($q) use ($like, $search) {
            $q->where('id', 'like', $like)
                ->orWhere('name', 'like', $like)
                ->orWhere('email', 'like', $like)
                ->orWhere('phone', 'like', $like)
                ->orWhere('mobile', 'like', $like)
                ->orWhereHas('getWebBusinessDetails', function ($bq) use ($like) {
                    $bq->where('company_name', 'like', $like)
                        ->orWhere('contactPerson', 'like', $like)
                        ->orWhere('contactMobile', 'like', $like)
                        ->orWhereHas('getCategoryDetails', function ($cq) use ($like) {
                            $cq->where('category', 'like', $like);
                        });
                });

            $status = strtolower($search);
            if (in_array($status, ['active', 'pending', 'rejected', 'deactivated'], true)) {
                if ($status === 'active') {
                    $q->orWhere(function ($inner) {
                        $inner->where('is_active_by_admin', 1)->where(function ($d) {
                            $d->whereNull('is_deactivated')->orWhere('is_deactivated', 0);
                        });
                    });
                } elseif ($status === 'pending') {
                    $q->orWhere(function ($inner) {
                        $inner->where(function ($a) {
                            $a->whereNull('is_active_by_admin')->orWhere('is_active_by_admin', 0);
                        })->where(function ($d) {
                            $d->whereNull('is_deactivated')->orWhere('is_deactivated', 0);
                        });
                    });
                } elseif ($status === 'rejected') {
                    $q->orWhere(function ($inner) {
                        $inner->where('is_deactivated', 1)->where(function ($a) {
                            $a->whereNull('is_active_by_admin')->orWhere('is_active_by_admin', 0);
                        });
                    });
                } elseif ($status === 'deactivated') {
                    $q->orWhere(function ($inner) {
                        $inner->where('is_deactivated', 1)->where('is_active_by_admin', 1);
                    });
                }
            }
        });
    }

    public function applyStageFilter($query, string $stage): void
    {
        if ($stage === 'all') {
            return;
        }

        if ($stage === 'pending_approval') {
            $this->scopeReadyForAdminApproval($query);

            return;
        }

        if ($stage === 'trial_no_documents') {
            $this->scopeTrialWithoutDocuments($query);

            return;
        }

        if ($stage === 'paid') {
            $query->whereHas('getWebUserSubscription', function ($q) {
                $q->where(function ($inner) {
                    $inner->whereNull('subscription_type')
                        ->orWhere('subscription_type', '')
                        ->orWhere('subscription_type', '!=', 'trial');
                });
            });

            return;
        }

        if ($stage === 'trial_ongoing' || $stage === 'trial_expired') {
            $today = Carbon::now('Asia/Kolkata')->toDateString();
            $this->scopeHasTrialWithoutPaidPlan($query);

            if ($stage === 'trial_ongoing') {
                $this->scopeTrialIsOngoing($query, $today);
            } else {
                $this->scopeTrialIsExpired($query, $today);
            }

            return;
        }

        $query->whereDoesntHave('getWebUserSubscription');

        if ($stage === 'documents') {
            $query->whereHas('getWebUserAttachment', function ($q) {
                $this->scopeHasDocuments($q);
            });

            return;
        }

        if ($stage === 'profile') {
            $query->whereDoesntHave('getWebUserAttachment', function ($q) {
                $this->scopeHasDocuments($q);
            })->where(function ($q) {
                $q->whereHas('getWebPersonalDetails')
                    ->orWhereHas('getWebBusinessDetails');
            });

            return;
        }

        $query->whereDoesntHave('getWebUserAttachment', function ($q) {
            $this->scopeHasDocuments($q);
        })->whereDoesntHave('getWebPersonalDetails')
            ->whereDoesntHave('getWebBusinessDetails');
    }

    public function onboardingStage(User $user): string
    {
        $subscription = $user->getWebUserSubscription;
        $type = $subscription !== null ? (string) ($subscription->subscription_type ?? '') : '';

        if ($user->is_active_by_admin == 1 && $type !== '' && $type !== 'trial') {
            return 'Paid plan — Active';
        }

        if ($type !== '') {
            if ($type === 'trial') {
                return $this->trialIsExpired($user, $subscription) ? 'Expired trial plan' : 'Ongoing trial plan';
            }

            return 'Paid plan — '.ucfirst($type);
        }

        if ($this->documentsUploadedCount($user) > 0) {
            return 'Documents uploaded';
        }

        if ($user->getWebPersonalDetails !== null || $user->getWebBusinessDetails !== null) {
            return 'Profile completed';
        }

        return 'OTP login only';
    }

    public function documentsUploadedCount(User $user): int
    {
        $attachment = $user->getWebUserAttachment;

        return $attachment !== null ? $attachment->uploadedDocumentsCount() : 0;
    }

    /**
     * @return array{start: string, end: string}
     */
    public function trialWindow(User $user): array
    {
        $subscription = $user->getWebUserSubscription;
        $type = $subscription !== null ? (string) ($subscription->subscription_type ?? '') : '';
        if ($subscription === null || $type !== 'trial') {
            return ['start' => '', 'end' => ''];
        }

        $startRaw = trim((string) ($subscription->created_at ?? ''));
        if ($startRaw === '') {
            $startRaw = trim((string) ($subscription->period_start ?? ''));
        }

        $endRaw = (string) ($this->trialEffectiveEnd($user, $subscription) ?? '');

        return [
            'start' => $this->formatTrialDateTime($startRaw, true),
            'end' => $this->formatTrialDateTime($endRaw, false),
        ];
    }

    public function statusLabel(User $user): string
    {
        if ((int) ($user->is_deactivated ?? 0) === 1 && (int) ($user->is_active_by_admin ?? 0) === 0) {
            return 'Rejected';
        }
        if ((int) ($user->is_deactivated ?? 0) === 1) {
            return 'Deactivated';
        }
        if ((int) ($user->is_active_by_admin ?? 0) === 1) {
            return 'Active';
        }

        return 'Pending';
    }

    private function trialIsExpired(User $user, $subscription): bool
    {
        $periodEnd = $this->trialEffectiveEnd($user, $subscription);
        if ($periodEnd === null) {
            return true;
        }

        return Carbon::parse($periodEnd, 'Asia/Kolkata')
            ->startOfDay()
            ->lt(Carbon::now('Asia/Kolkata')->startOfDay());
    }

    private function trialEffectiveEnd(User $user, $subscription): ?string
    {
        $periodEnd = trim((string) ($subscription->period_end ?? ''));
        if ($periodEnd !== '') {
            return $periodEnd;
        }

        $expiredOn = trim((string) ($user->expired_on ?? ''));

        return $expiredOn !== '' ? $expiredOn : null;
    }

    private function formatTrialDateTime(string $value, bool $withTime): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }

        try {
            $date = Carbon::parse($value, 'Asia/Kolkata')->timezone('Asia/Kolkata');
        } catch (\Throwable $e) {
            return $value;
        }

        if ($withTime || preg_match('/\d{2}:\d{2}/', $value) === 1) {
            return $date->format('d-m-Y H:i');
        }

        return $date->format('d-m-Y');
    }

    /**
     * Users who finished onboarding (personal + business + documents + trial)
     * and are still waiting for admin approval.
     */
    private function scopeReadyForAdminApproval($query): void
    {
        $this->scopeHasTrialWithoutPaidPlan($query);

        $query->whereHas('getWebPersonalDetails')
            ->whereHas('getWebBusinessDetails')
            ->whereHas('getWebUserAttachment', function ($q) {
                $this->scopeHasDocuments($q);
            })
            ->where(function ($a) {
                $a->whereNull('is_active_by_admin')->orWhere('is_active_by_admin', 0);
            });

        if (Schema::hasColumn('users', 'is_deactivated')) {
            $query->where(function ($d) {
                $d->whereNull('is_deactivated')->orWhere('is_deactivated', 0);
            });
        }
    }

    /**
     * Personal and business details are saved, a trial has started, and no document is uploaded.
     */
    private function scopeTrialWithoutDocuments($query): void
    {
        $this->scopeHasTrialWithoutPaidPlan($query);

        $query->whereHas('getWebPersonalDetails')
            ->whereHas('getWebBusinessDetails')
            ->whereDoesntHave('getWebUserAttachment', function ($q) {
                $this->scopeHasDocuments($q);
            });
    }

    private function scopeHasTrialWithoutPaidPlan($query): void
    {
        $query->whereHas('getWebUserSubscription', function ($q) {
            $q->whereRaw('LOWER(TRIM(subscription_type)) = ?', ['trial']);
        })->whereDoesntHave('getWebUserSubscription', function ($q) {
            $q->where(function ($inner) {
                $inner->whereNull('subscription_type')
                    ->orWhere('subscription_type', '')
                    ->orWhereRaw('LOWER(TRIM(subscription_type)) != ?', ['trial']);
            });
        });
    }

    private function latestSubscriptionIdSubquery($query): void
    {
        $query->selectRaw('MAX(id)')
            ->from('web_user_subscription')
            ->groupBy('user_id');
    }

    private function scopeLatestTrialSubscription($query, callable $constraint): void
    {
        $query->whereExists(function ($sub) use ($constraint) {
            $sub->selectRaw('1')
                ->from('web_user_subscription as latest_trial')
                ->whereColumn('latest_trial.user_id', 'users.id')
                ->whereIn('latest_trial.id', function ($ids) {
                    $this->latestSubscriptionIdSubquery($ids);
                })
                ->whereRaw('LOWER(TRIM(latest_trial.subscription_type)) = ?', ['trial']);
            $constraint($sub);
        });
    }

    private function scopeTrialIsOngoing($query, string $today): void
    {
        $query->where(function ($q) use ($today) {
            $q->where(function ($dated) use ($today) {
                $this->scopeLatestTrialSubscription($dated, function ($sub) use ($today) {
                    $sub->whereNotNull('latest_trial.period_end')
                        ->whereDate('latest_trial.period_end', '>=', $today);
                });
            })->orWhere(function ($fallback) use ($today) {
                $this->scopeLatestTrialSubscription($fallback, function ($sub) {
                    $sub->whereNull('latest_trial.period_end');
                });
                $fallback->whereNotNull('users.expired_on')
                    ->where('users.expired_on', '!=', '')
                    ->whereDate('users.expired_on', '>=', $today);
            });
        });
    }

    private function scopeTrialIsExpired($query, string $today): void
    {
        $query->where(function ($q) use ($today) {
            $q->where(function ($dated) use ($today) {
                $this->scopeLatestTrialSubscription($dated, function ($sub) use ($today) {
                    $sub->whereNotNull('latest_trial.period_end')
                        ->whereDate('latest_trial.period_end', '<', $today);
                });
            })->orWhere(function ($fallback) use ($today) {
                $this->scopeLatestTrialSubscription($fallback, function ($sub) {
                    $sub->whereNull('latest_trial.period_end');
                });
                $fallback->where(function ($expiredOn) use ($today) {
                    $expiredOn->whereNull('users.expired_on')
                        ->orWhere('users.expired_on', '')
                        ->orWhereDate('users.expired_on', '<', $today);
                });
            });
        });
    }

    private function scopeHasDocuments($query): void
    {
        $query->where(function ($q) {
            $q->where(function ($inner) {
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
    }
}
