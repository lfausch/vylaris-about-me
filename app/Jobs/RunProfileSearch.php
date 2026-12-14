<?php

namespace App\Jobs;

use App\Models\AiRun;
use App\Services\ProfileAssistant;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class RunProfileSearch implements ShouldQueue
{
    use Queueable;

    // Stays below the queue's retry_after of 90 seconds.
    public int $timeout = 85;

    public int $tries = 1;

    public function __construct(public int $run) {}

    public function handle(ProfileAssistant $assistant): void
    {
        // Claimed in one statement, so no second worker repeats the paid request.
        if (! AiRun::whereKey($this->run)->where('status', 'queued')->update(['status' => 'running'])) {
            return;
        }
        $run = AiRun::findOrFail($this->run);
        try {
            $run->update(['status' => 'done', 'result' => $assistant->research($run->input)]);
        } catch (Throwable $e) {
            report($e);
            $run->update(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 250)]);
        }
    }

    public function failed(?Throwable $e): void
    {
        AiRun::whereKey($this->run)->whereIn('status', ['queued', 'running'])->update(['status' => 'failed']);
    }
}
