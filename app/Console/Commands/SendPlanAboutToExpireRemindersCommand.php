<?php

namespace App\Console\Commands;

use App\Support\PlanAboutToExpireReminder;
use Illuminate\Console\Command;

class SendPlanAboutToExpireRemindersCommand extends Command
{
    protected $signature = 'mail:plan-about-to-expire
                            {--dry-run : Count recipients without sending}';

    protected $description = 'Queue plan about-to-expire reminders at 7, 3 and 1 day(s) before expiry (IST)';

    public function handle(): int
    {
        if ($this->option('dry-run')) {
            $counts = PlanAboutToExpireReminder::countDueToday();
            foreach ($counts as $days => $count) {
                $this->info($days.'-day: '.$count.' recipient(s)');
            }

            return self::SUCCESS;
        }

        $result = PlanAboutToExpireReminder::sendDueReminders();

        $this->info('Queued '.$result['emailed'].' reminder(s); skipped '.$result['skipped'].'.');
        foreach ($result['by_days'] as $days => $count) {
            $this->line('  '.$days.'-day: '.$count);
        }

        return self::SUCCESS;
    }
}
