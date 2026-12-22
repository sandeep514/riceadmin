<?php

namespace App\Console\Commands;

use App\Export\DailyWebUserReportExport;
use App\Support\QueuedMail;
use App\Support\WebUserReportQueries;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;

class SendDailyWebUserReportCommand extends Command
{
    protected $signature = 'report:daily-web-users
                            {--email= : Comma-separated override recipients}';

    protected $description = 'Send daily multi-sheet web users report email (today / 30-day counts / pending approval / pending profile)';

    public function handle(): int
    {
        @ini_set('memory_limit', '512M');

        $emails = $this->resolveEmails();
        if ($emails === []) {
            $this->error('No recipient email configured. Set DAILY_WEB_USER_REPORT_TO or pass --email=');

            return self::FAILURE;
        }

        $relations = WebUserReportQueries::userListRelations();

        $todayRegistered = WebUserReportQueries::todayRegistered()
            ->with($relations)
            ->get();
        $pendingApproval = WebUserReportQueries::pendingApproval()
            ->with($relations)
            ->get();
        $pendingProfile = WebUserReportQueries::pendingProfile()
            ->with($relations)
            ->get();
        $last30DayCounts = WebUserReportQueries::registrationCountsLast30Days();
        $last30Total = (int) $last30DayCounts->sum('count');

        $reportDate = Carbon::now(WebUserReportQueries::TIMEZONE)->format('d M Y');
        $counts = [
            'today' => $todayRegistered->count(),
            'pending_approval' => $pendingApproval->count(),
            'pending_profile' => $pendingProfile->count(),
            'last_30_total' => $last30Total,
        ];

        $this->info(sprintf(
            'Building report %s — today=%d, pending approval=%d, pending profile=%d, last30=%d',
            $reportDate,
            $counts['today'],
            $counts['pending_approval'],
            $counts['pending_profile'],
            $counts['last_30_total']
        ));

        try {
            $export = new DailyWebUserReportExport(
                $todayRegistered,
                $last30DayCounts,
                $pendingApproval,
                $pendingProfile
            );
            $xlsxBinary = Excel::raw($export, ExcelWriter::XLSX);
            $filename = 'SNTC_daily_web_users_'.Carbon::now(WebUserReportQueries::TIMEZONE)->format('Ymd').'.xlsx';

            foreach ($emails as $email) {
                Mail::send('mail.dailyWebUserReport', [
                    'reportDate' => $reportDate,
                    'counts' => $counts,
                ], function ($message) use ($email, $xlsxBinary, $filename, $reportDate) {
                    $message->to($email)
                        ->from('info@sntcgroup.com', QueuedMail::normalizeSntcFromName('SNTC Team - India'))
                        ->subject(QueuedMail::normalizeSntcSubject('Daily Web Users Report — '.$reportDate))
                        ->attachData($xlsxBinary, $filename, [
                            'mime' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        ]);
                });

                $this->info('Sent to '.$email);
            }

            Log::info('Daily web users report sent', [
                'emails' => $emails,
                'counts' => $counts,
            ]);

            return self::SUCCESS;
        } catch (\Throwable $e) {
            Log::error('Daily web users report failed: '.$e->getMessage(), [
                'emails' => $emails,
            ]);
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }

    /**
     * @return list<string>
     */
    private function resolveEmails(): array
    {
        $override = trim((string) $this->option('email'));
        $raw = $override !== ''
            ? $override
            : (string) config('mail.daily_web_user_report_to', 'info@sntcgroup.com,rbajaj@sntcgroup.com');

        $emails = [];
        foreach (preg_split('/\s*,\s*/', $raw) ?: [] as $email) {
            $email = trim((string) $email);
            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $emails[] = $email;
            }
        }

        return array_values(array_unique($emails));
    }
}
