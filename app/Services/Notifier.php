<?php

namespace App\Services;

use App\Jobs\SendNotice;
use App\Models\Notice;
use App\Models\NoticeTemplate;
use App\Models\User;

class Notifier
{
    public function send(User $user, string $event, array $data = []): void
    {
        $prefs = $user->notification_prefs[$event] ?? ['app' => true, 'mail' => false];
        if (empty($prefs['app']) && empty($prefs['mail'])) {
            return;
        }

        $template = NoticeTemplate::where('event', $event)->where('locale', $user->locale)->first();
        $replace = [];
        foreach ($data as $key => $value) {
            if (is_scalar($value)) {
                $replace['{'.$key.'}'] = (string) $value;
            }
        }
        $title = strtr($template?->title ?? __(config("platform.events.$event", $event), [], $user->locale), $replace);
        $body = strtr($template?->body ?? implode(' · ', array_slice(array_values($replace), 0, 3)), $replace);

        $notice = Notice::create([
            'user_id' => $user->id, 'event' => $event, 'title' => mb_substr($title, 0, 250),
            'body' => mb_substr($body, 0, 1000),
            'read_at' => empty($prefs['app']) ? now() : null,
            'mail_status' => empty($prefs['mail']) ? 'skipped' : 'pending',
        ]);

        if (! empty($prefs['mail'])) {
            SendNotice::dispatch($notice->id)->afterCommit();
        }
    }
}
