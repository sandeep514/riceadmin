<?php

namespace App\Services;

use App\User;
use App\WebUserAdminNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class WebUserAdminNotificationService
{
    public const SECTION_PERSONAL = 'personal';

    public const SECTION_BUSINESS = 'business';

    public const SECTION_DOCUMENTS = 'documents';

    public function tableReady(): bool
    {
        return Schema::hasTable('web_user_admin_notifications');
    }

    /**
     * @param  list<string>  $sections
     */
    public function recordAccountUpdate(int $userId, array $sections): void
    {
        if ($userId < 1 || ! $this->tableReady()) {
            return;
        }

        $sections = $this->normalizeSections($sections);
        if ($sections === []) {
            return;
        }

        try {
            $user = User::query()
                ->with(['getWebPersonalDetails', 'getWebBusinessDetails', 'getWebUserAttachment', 'getWebUserSubscription'])
                ->find($userId);
            if (! $user) {
                return;
            }

            $stageLabel = app(WebUserListService::class)->onboardingStage($user);
            $existing = WebUserAdminNotification::query()
                ->where('user_id', $userId)
                ->where('is_read', 0)
                ->orderByDesc('id')
                ->first();

            if ($existing) {
                $sections = $this->normalizeSections(array_merge(
                    $this->normalizeSections(explode(',', (string) $existing->changed_sections)),
                    $sections
                ));
                $existing->update([
                    'changed_sections' => implode(',', $sections),
                    'stage_label' => $stageLabel,
                    'message' => $this->messageFor($sections),
                ]);

                return;
            }

            WebUserAdminNotification::query()->create([
                'user_id' => $userId,
                'changed_sections' => implode(',', $sections),
                'stage_label' => $stageLabel,
                'message' => $this->messageFor($sections),
                'is_read' => 0,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Web user admin notification failed: '.$e->getMessage(), [
                'user_id' => $userId,
            ]);
        }
    }

    public function unreadCount(): int
    {
        if (! $this->tableReady()) {
            return 0;
        }

        return (int) WebUserAdminNotification::query()->where('is_read', 0)->count();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function recentForAdmin(int $limit = 50): Collection
    {
        if (! $this->tableReady()) {
            return collect();
        }

        $list = app(WebUserListService::class);

        return WebUserAdminNotification::query()
            ->with(['user.getWebPersonalDetails', 'user.getWebBusinessDetails', 'user.getWebUserAttachment', 'user.getWebUserSubscription'])
            ->orderBy('is_read')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(function (WebUserAdminNotification $notification) use ($list) {
                $user = $notification->user;
                $stage = $user ? $list->onboardingStage($user) : (string) ($notification->stage_label ?? '');

                return [
                    'id' => (int) $notification->id,
                    'user_id' => (int) $notification->user_id,
                    'name' => $user ? (trim((string) $user->name) !== '' ? $user->name : 'User #'.$user->id) : 'User #'.$notification->user_id,
                    'email' => $user->email ?? '',
                    'mobile' => $user->mobile ?? ($user->phone ?? ''),
                    'message' => (string) $notification->message,
                    'stage' => $stage,
                    'is_read' => (int) $notification->is_read === 1,
                    'updated_at' => $this->formatTime($notification->updated_at ?? $notification->created_at),
                ];
            });
    }

    public function markRead(int $id): void
    {
        if ($id < 1 || ! $this->tableReady()) {
            return;
        }

        WebUserAdminNotification::query()
            ->where('id', $id)
            ->where('is_read', 0)
            ->update([
                'is_read' => 1,
                'read_at' => Carbon::now(),
            ]);
    }

    public function markAllRead(): void
    {
        if (! $this->tableReady()) {
            return;
        }

        WebUserAdminNotification::query()
            ->where('is_read', 0)
            ->update([
                'is_read' => 1,
                'read_at' => Carbon::now(),
            ]);
    }

    public function userHasSavedProfile(int $userId): bool
    {
        $user = User::query()
            ->with(['getWebPersonalDetails', 'getWebBusinessDetails', 'getWebUserAttachment'])
            ->find($userId);
        if (! $user) {
            return false;
        }

        if ($user->getWebPersonalDetails !== null || $user->getWebBusinessDetails !== null) {
            return true;
        }

        $attachment = $user->getWebUserAttachment;

        return $attachment !== null && $attachment->uploadedDocumentsCount() > 0;
    }

    /**
     * @param  list<string>|array<int, string>  $sections
     * @return list<string>
     */
    private function normalizeSections(array $sections): array
    {
        $allowed = [
            self::SECTION_PERSONAL => true,
            self::SECTION_BUSINESS => true,
            self::SECTION_DOCUMENTS => true,
        ];
        $normalized = [];
        foreach ($sections as $section) {
            $section = strtolower(trim((string) $section));
            if (isset($allowed[$section])) {
                $normalized[$section] = $section;
            }
        }

        return array_values($normalized);
    }

    /**
     * @param  list<string>  $sections
     */
    private function messageFor(array $sections): string
    {
        $labels = [
            self::SECTION_PERSONAL => 'personal details',
            self::SECTION_BUSINESS => 'business details',
            self::SECTION_DOCUMENTS => 'documents',
        ];
        $parts = [];
        foreach ($sections as $section) {
            $parts[] = $labels[$section];
        }

        if (count($parts) === 1) {
            return 'Updated '.$parts[0];
        }
        if (count($parts) === 2) {
            return 'Updated '.$parts[0].' and '.$parts[1];
        }

        return 'Updated '.$parts[0].', '.$parts[1].', and '.$parts[2];
    }

    private function formatTime($value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return Carbon::parse($value)->timezone('Asia/Kolkata')->format('d-m-Y, g:i A');
    }
}
