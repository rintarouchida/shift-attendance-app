<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Enums\ShiftWeekStatus;
use App\Models\ShiftWeek;
use App\Models\User;
use App\Notifications\AvailabilityReminder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class RemindAvailabilitySubmission extends Command
{
    protected $signature = 'shifts:remind';

    protected $description = '翌日が締め切りの週について、シフト希望が未提出のスタッフにメールを送る';

    public function handle(): int
    {
        $tomorrow = today()->addDay();
        $weeks = ShiftWeek::where('status', ShiftWeekStatus::Draft)
            ->whereBetween('submission_deadline_at', [$tomorrow, $tomorrow->endOfDay()])
            ->get();

        foreach ($weeks as $week) {
            $staff = User::where('role', Role::Staff)->where('is_active', true)
                ->whereNotIn('id', $week->submissions()->select('user_id'))
                ->get();

            Notification::send($staff, new AvailabilityReminder($week));
            $this->info(ShiftWeek::label($week->week_start_date).'：'.$staff->count().'人に送信');
        }

        return self::SUCCESS;
    }
}
