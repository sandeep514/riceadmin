<?php

namespace App\Services;

use App\User;
use App\WebBusinessDetails;
use App\WebPersonalDetails;
use App\WebUserAdminNotification;
use App\WebUserAttachment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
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

    public function changesColumnReady(): bool
    {
        return $this->tableReady() && Schema::hasColumn('web_user_admin_notifications', 'changes');
    }

    /**
     * @return array{personal: array<string, mixed>, business: array<string, mixed>, documents: array<string, mixed>, account: array<string, mixed>}
     */
    public function snapshot(int $userId): array
    {
        $user = User::query()->find($userId);
        $personal = WebPersonalDetails::query()->where('user_id', $userId)->first();
        $business = WebBusinessDetails::query()->where('user_id', $userId)->first();
        $attachment = WebUserAttachment::query()->where('user_id', $userId)->first();

        return [
            'personal' => $this->rowValues($personal, [
                'firstname', 'lastname', 'avatar', 'email', 'phone_number', 'state', 'district',
                'address', 'farmer_unique_id', 'pan_card',
            ]),
            'business' => $this->rowValues($business, [
                'company_name', 'product', 'contactPerson', 'contactMobile', 'designation', 'address',
                'registered_email', 'phone', 'locality', 'landmark', 'state', 'city', 'selected_category',
            ]),
            'documents' => [
                'panCard' => $this->documentName($attachment?->panCard),
                'farmer_file' => $this->documentName($attachment?->farmer_file),
                'gst_fssai' => $this->documentName($attachment?->resolveGstFssaiRelativePath()),
            ],
            'account' => [
                'role' => $user?->role,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return list<array{section: string, field: string, label: string, old: string, new: string}>
     */
    public function diff(array $before, array $after): array
    {
        $changes = [];
        foreach ($this->fieldMap() as $section => $fields) {
            foreach ($fields as $field => $meta) {
                $oldRaw = $before[$section][$field] ?? null;
                $newRaw = $after[$section][$field] ?? null;
                if ($this->sameValue($oldRaw, $newRaw)) {
                    continue;
                }
                $changes[] = [
                    'section' => $section === 'account' ? self::SECTION_PERSONAL : $section,
                    'field' => $field,
                    'label' => $meta['label'],
                    'old' => $this->displayValue($section, $field, $oldRaw, $meta['resolve'] ?? null),
                    'new' => $this->displayValue($section, $field, $newRaw, $meta['resolve'] ?? null),
                ];
            }
        }

        return $changes;
    }

    /**
     * @param  list<string>  $sections
     * @param  list<array<string, mixed>>  $changes
     */
    public function recordAccountUpdate(int $userId, array $sections, array $changes = []): void
    {
        if ($userId < 1 || ! $this->tableReady()) {
            return;
        }

        $changes = $this->normalizeChanges($changes);
        if ($changes !== []) {
            $sections = $this->sectionsFromChanges($changes);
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
                $mergedChanges = $this->mergeChanges($this->storedChanges($existing), $changes);
                if ($mergedChanges !== []) {
                    $sections = $this->normalizeSections(array_merge($sections, $this->sectionsFromChanges($mergedChanges)));
                }
                $payload = [
                    'changed_sections' => implode(',', $sections),
                    'stage_label' => $stageLabel,
                    'message' => $this->messageFor($sections, $mergedChanges),
                ];
                if ($this->changesColumnReady()) {
                    $payload['changes'] = $mergedChanges;
                }
                $existing->update($payload);

                return;
            }

            $payload = [
                'user_id' => $userId,
                'changed_sections' => implode(',', $sections),
                'stage_label' => $stageLabel,
                'message' => $this->messageFor($sections, $changes),
                'is_read' => 0,
            ];
            if ($this->changesColumnReady()) {
                $payload['changes'] = $changes;
            }
            WebUserAdminNotification::query()->create($payload);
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
     * @return array{from: string, to: string}
     */
    public function defaultSeenRange(): array
    {
        $today = Carbon::now('Asia/Kolkata');

        return [
            'from' => $today->copy()->subDays(6)->toDateString(),
            'to' => $today->toDateString(),
        ];
    }

    public function normalizeSeenDate(?string $value, string $fallback): string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return $fallback;
        }

        try {
            return Carbon::parse($value, 'Asia/Kolkata')->toDateString();
        } catch (\Throwable $e) {
            return $fallback;
        }
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function pendingForAdmin(int $limit = 100): Collection
    {
        return $this->listForAdmin(false, null, null, $limit);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function seenForAdmin(string $from, string $to, int $limit = 200): Collection
    {
        return $this->listForAdmin(true, $from, $to, $limit);
    }

    public function seenCount(string $from, string $to): int
    {
        if (! $this->tableReady()) {
            return 0;
        }

        $query = WebUserAdminNotification::query()->where('is_read', 1);
        $this->applySeenDateFilter($query, $from, $to);

        return (int) $query->count();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function listForAdmin(bool $seen, ?string $from, ?string $to, int $limit): Collection
    {
        if (! $this->tableReady()) {
            return collect();
        }

        $list = app(WebUserListService::class);
        $query = WebUserAdminNotification::query()
            ->with(['user.getWebPersonalDetails', 'user.getWebBusinessDetails', 'user.getWebUserAttachment', 'user.getWebUserSubscription'])
            ->where('is_read', $seen ? 1 : 0)
            ->orderByDesc($seen ? 'read_at' : 'updated_at')
            ->orderByDesc('id')
            ->limit($limit);

        if ($seen) {
            $this->applySeenDateFilter($query, (string) $from, (string) $to);
        }

        return $query->get()->map(function (WebUserAdminNotification $notification) use ($list) {
            $user = $notification->user;
            $stage = $user ? $list->onboardingStage($user) : (string) ($notification->stage_label ?? '');
            $when = $notification->is_read
                ? ($notification->read_at ?? $notification->updated_at ?? $notification->created_at)
                : ($notification->updated_at ?? $notification->created_at);

            return [
                'id' => (int) $notification->id,
                'user_id' => (int) $notification->user_id,
                'name' => $user ? (trim((string) $user->name) !== '' ? $user->name : 'User #'.$user->id) : 'User #'.$notification->user_id,
                'email' => $user->email ?? '',
                'mobile' => $user->mobile ?? ($user->phone ?? ''),
                'message' => (string) $notification->message,
                'changes' => $this->storedChanges($notification),
                'stage' => $stage,
                'is_read' => (int) $notification->is_read === 1,
                'updated_at' => $this->formatTime($when),
            ];
        });
    }

    private function applySeenDateFilter($query, string $from, string $to): void
    {
        if ($from !== '') {
            $start = Carbon::parse($from, 'Asia/Kolkata')->startOfDay();
            $query->where(function ($q) use ($start) {
                $q->where('read_at', '>=', $start)
                    ->orWhere(function ($fallback) use ($start) {
                        $fallback->whereNull('read_at')->where('updated_at', '>=', $start);
                    });
            });
        }
        if ($to !== '') {
            $end = Carbon::parse($to, 'Asia/Kolkata')->endOfDay();
            $query->where(function ($q) use ($end) {
                $q->where('read_at', '<=', $end)
                    ->orWhere(function ($fallback) use ($end) {
                        $fallback->whereNull('read_at')->where('updated_at', '<=', $end);
                    });
            });
        }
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
     * @return array<string, array<string, array{label: string, resolve?: string}>>
     */
    private function fieldMap(): array
    {
        return [
            'personal' => [
                'firstname' => ['label' => 'First name'],
                'lastname' => ['label' => 'Last name'],
                'avatar' => ['label' => 'Photo'],
                'email' => ['label' => 'Email'],
                'phone_number' => ['label' => 'Phone'],
                'state' => ['label' => 'State', 'resolve' => 'state'],
                'district' => ['label' => 'District', 'resolve' => 'city'],
                'address' => ['label' => 'Address'],
                'farmer_unique_id' => ['label' => 'Farmer unique ID'],
                'pan_card' => ['label' => 'PAN number'],
            ],
            'business' => [
                'company_name' => ['label' => 'Company name'],
                'product' => ['label' => 'Product'],
                'contactPerson' => ['label' => 'Contact person'],
                'contactMobile' => ['label' => 'Contact mobile'],
                'designation' => ['label' => 'Designation'],
                'address' => ['label' => 'Business address'],
                'registered_email' => ['label' => 'Registered email'],
                'phone' => ['label' => 'Business phone'],
                'locality' => ['label' => 'Locality'],
                'landmark' => ['label' => 'Landmark'],
                'state' => ['label' => 'Business state', 'resolve' => 'state'],
                'city' => ['label' => 'City', 'resolve' => 'city'],
                'selected_category' => ['label' => 'Category', 'resolve' => 'category'],
            ],
            'documents' => [
                'panCard' => ['label' => 'PAN document'],
                'farmer_file' => ['label' => 'Farmer document'],
                'gst_fssai' => ['label' => 'GST/FSSAI document'],
            ],
            'account' => [
                'role' => ['label' => 'Role', 'resolve' => 'role'],
            ],
        ];
    }

    /**
     * @param  list<string>  $fields
     * @return array<string, mixed>
     */
    private function rowValues($row, array $fields): array
    {
        $values = [];
        foreach ($fields as $field) {
            $values[$field] = $row ? ($row->{$field} ?? null) : null;
        }

        return $values;
    }

    private function documentName($value): string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }

        return basename($value);
    }

    private function sameValue($old, $new): bool
    {
        return trim((string) ($old ?? '')) === trim((string) ($new ?? ''));
    }

    private function displayValue(string $section, string $field, $value, ?string $resolve): string
    {
        $raw = trim((string) ($value ?? ''));
        if ($raw === '') {
            return '';
        }

        if ($resolve === 'state' && ctype_digit($raw) && Schema::hasTable('web_states')) {
            $name = DB::table('web_states')->where('id', (int) $raw)->value('state_name');
            if (is_string($name) && trim($name) !== '') {
                return trim($name);
            }
        }
        if ($resolve === 'city' && ctype_digit($raw) && Schema::hasTable('web_cities')) {
            $name = DB::table('web_cities')->where('id', (int) $raw)->value('city_name');
            if (is_string($name) && trim($name) !== '') {
                return trim($name);
            }
        }
        if ($resolve === 'category' && ctype_digit($raw) && Schema::hasTable('category')) {
            $name = DB::table('category')->where('id', (int) $raw)->value('category');
            if (is_string($name) && trim($name) !== '') {
                return trim($name);
            }
        }
        if ($resolve === 'role' && ctype_digit($raw) && Schema::hasTable('roles')) {
            $name = DB::table('roles')->where('id', (int) $raw)->value('name');
            if (is_string($name) && trim($name) !== '') {
                return trim($name);
            }
        }

        if ($section === 'documents' || $field === 'avatar') {
            return basename($raw);
        }

        return $raw;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function storedChanges(WebUserAdminNotification $notification): array
    {
        if (! $this->changesColumnReady()) {
            return [];
        }

        return $this->normalizeChanges(is_array($notification->changes) ? $notification->changes : []);
    }

    /**
     * @param  list<array<string, mixed>>|array<int, mixed>  $changes
     * @return list<array{section: string, field: string, label: string, old: string, new: string}>
     */
    private function normalizeChanges(array $changes): array
    {
        $normalized = [];
        foreach ($changes as $change) {
            if (! is_array($change)) {
                continue;
            }
            $field = trim((string) ($change['field'] ?? ''));
            $label = trim((string) ($change['label'] ?? $field));
            if ($field === '' || $label === '') {
                continue;
            }
            $normalized[] = [
                'section' => trim((string) ($change['section'] ?? '')),
                'field' => $field,
                'label' => $label,
                'old' => trim((string) ($change['old'] ?? '')),
                'new' => trim((string) ($change['new'] ?? '')),
            ];
        }

        return $normalized;
    }

    /**
     * @param  list<array{section: string, field: string, label: string, old: string, new: string}>  $existing
     * @param  list<array{section: string, field: string, label: string, old: string, new: string}>  $incoming
     * @return list<array{section: string, field: string, label: string, old: string, new: string}>
     */
    private function mergeChanges(array $existing, array $incoming): array
    {
        $merged = [];
        foreach (array_merge($existing, $incoming) as $change) {
            $key = $change['section'].'.'.$change['field'];
            if (! isset($merged[$key])) {
                $merged[$key] = $change;
                continue;
            }
            $merged[$key]['new'] = $change['new'];
            $merged[$key]['label'] = $change['label'];
        }

        return array_values(array_filter($merged, function (array $change) {
            return $change['old'] !== $change['new'];
        }));
    }

    /**
     * @param  list<array{section: string, field: string, label: string, old: string, new: string}>  $changes
     * @return list<string>
     */
    private function sectionsFromChanges(array $changes): array
    {
        $sections = [];
        foreach ($changes as $change) {
            $sections[] = $change['section'];
        }

        return $this->normalizeSections($sections);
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
     * @param  list<array<string, mixed>>  $changes
     */
    private function messageFor(array $sections, array $changes = []): string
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
            $message = 'Updated '.$parts[0];
        } elseif (count($parts) === 2) {
            $message = 'Updated '.$parts[0].' and '.$parts[1];
        } else {
            $message = 'Updated '.$parts[0].', '.$parts[1].', and '.$parts[2];
        }

        $count = count($changes);
        if ($count === 1) {
            return $message.' (1 field)';
        }
        if ($count > 1) {
            return $message.' ('.$count.' fields)';
        }

        return $message;
    }

    private function formatTime($value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return Carbon::parse($value)->timezone('Asia/Kolkata')->format('d-m-Y, g:i A');
    }
}
