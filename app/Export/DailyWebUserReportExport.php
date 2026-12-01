<?php

namespace App\Export;

use App\Export\Sheets\RegistrationDailyCountsSheet;
use App\Export\Sheets\WebUserListSheet;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class DailyWebUserReportExport implements WithMultipleSheets
{
    public function __construct(
        private Collection $todayRegistered,
        private Collection $last30DayCounts,
        private Collection $pendingApproval,
        private Collection $pendingProfile
    ) {
    }

    public function sheets(): array
    {
        return [
            new WebUserListSheet('Today Registered', $this->todayRegistered),
            new RegistrationDailyCountsSheet($this->last30DayCounts),
            new WebUserListSheet('Pending Approval', $this->pendingApproval),
            new WebUserListSheet('Pending Profile', $this->pendingProfile),
        ];
    }
}
