<?php

namespace App\Jobs;

use App\Models\Notice;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendNotice implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $noticeId) {}

    public function handle(): void
    {
        $notice = Notice::with('user')->find($this->noticeId);
        if (! $notice || $notice->mail_status === 'sent') {
            return;
        }
        $notice->increment('mail_attempts');
        try {
            Mail::raw($notice->title."\n\n".$notice->body, fn ($m) => $m->to($notice->user->email)->subject($notice->title));
            $notice->update(['mail_status' => 'sent']);
        } catch (Throwable $e) {
            report($e);
            $notice->update(['mail_status' => 'failed']); // retried by the scheduler, max 3
        }
    }
}
