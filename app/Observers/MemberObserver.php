<?php

namespace App\Observers;

use App\Models\Member;
use App\Services\GoogleSheets\GoogleSheetsSyncService;

class MemberObserver
{
    public function __construct(protected GoogleSheetsSyncService $syncService)
    {
    }

    public function created(Member $member): void
    {
        $this->syncService->pushMember($member);
    }

    public function updated(Member $member): void
    {
        if (!$member->wasChanged([
            'full_name',
            'phone',
            'end_date',
            'status',
            'payment_status',
            'sheet_member_no',
            'member_code',
        ])) {
            return;
        }

        $this->syncService->pushMember($member);
    }

    public function deleted(Member $member): void
    {
        $this->syncService->deleteFromSheet($member);
    }
}
