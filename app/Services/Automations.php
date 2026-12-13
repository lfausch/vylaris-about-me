<?php

namespace App\Services;

use App\Models\Automation;
use App\Models\AutomationRun;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Step types: condition {field,op,value,then[],else[]}, delay {minutes},
 * email {to,subject,body}, webhook {url}, chat {url,text}, notify {title}.
 * A run keeps its remaining steps as a queue, so it can sleep and resume.
 */
class Automations
{
    public const OPERATORS = ['equals', 'not_equals', 'contains', 'greater', 'less', 'not_empty'];

    public function __construct(private SafeHttp $http) {}

    public function start(Automation $automation, array $payload): AutomationRun
    {
        return AutomationRun::create([
            'automation_id' => $automation->id, 'payload' => $payload,
            'queue' => $automation->steps, 'log' => [],
        ]);
    }

    public function resume(AutomationRun $run): void
    {
        // Claim the run so two workers never execute it twice.
        $claimed = AutomationRun::whereKey($run->id)->whereIn('status', ['pending', 'waiting'])->update(['status' => 'running']);
        if (! $claimed) {
            return;
        }
        $queue = $run->queue;
        $log = $run->log;

        while ($step = array_shift($queue)) {
            $entry = ['type' => $step['type'], 'at' => now()->toIso8601String()];
            try {
                if ($step['type'] === 'delay') {
                    $log[] = $entry + ['ok' => true, 'info' => $step['minutes'].' min'];
                    $run->update(['status' => 'waiting', 'queue' => $queue, 'log' => $log, 'resume_at' => now()->addMinutes((int) $step['minutes'])]);

                    return;
                }
                if ($step['type'] === 'condition') {
                    $match = $this->matches($step, $run->payload);
                    $queue = array_merge($step[$match ? 'then' : 'else'] ?? [], $queue);
                    $log[] = $entry + ['ok' => true, 'info' => $match ? 'then' : 'else'];

                    continue;
                }
                $this->perform($step, $run);
                $log[] = $entry + ['ok' => true];
            } catch (Throwable $e) {
                $log[] = $entry + ['ok' => false, 'info' => mb_substr($e->getMessage(), 0, 300)];
                if (($step['on_error'] ?? 'stop') !== 'continue') {
                    $run->update(['status' => 'failed', 'queue' => $queue, 'log' => $log, 'resume_at' => null]);

                    return;
                }
            }
        }

        $run->update(['status' => 'done', 'queue' => [], 'log' => $log, 'resume_at' => null]);
    }

    public function matches(array $step, array $payload): bool
    {
        $actual = (string) (data_get($payload, $step['field']) ?? '');
        $expected = (string) ($step['value'] ?? '');

        return match ($step['op']) {
            'equals' => $actual === $expected,
            'not_equals' => $actual !== $expected,
            'contains' => $expected !== '' && mb_stripos($actual, $expected) !== false,
            'greater' => (float) $actual > (float) $expected,
            'less' => (float) $actual < (float) $expected,
            'not_empty' => $actual !== '',
            default => false,
        };
    }

    private function fill(string $text, array $payload): string
    {
        return preg_replace_callback('/\{([\w.]+)\}/', fn ($m) => (string) (is_scalar($v = data_get($payload, $m[1])) ? $v : ''), $text);
    }

    private function perform(array $step, AutomationRun $run): void
    {
        $payload = $run->payload;
        $organization = $run->automation->organization;
        switch ($step['type']) {
            case 'email':
                // Only members: automations must not become an open mail relay.
                $member = User::where('email', $step['to'])
                    ->whereIn('id', Membership::whereIn('organization_id', $organization->lineage())->pluck('user_id'))->exists();
                if (! $member) {
                    throw new \RuntimeException('Recipient is not a member of the organisation');
                }
                Mail::raw($this->fill($step['body'] ?? '', $payload), fn ($m) => $m->to($step['to'])->subject($this->fill($step['subject'] ?? 'Automation', $payload)));
                break;
            case 'webhook':
                $this->http->post($step['url'], json_encode($payload))->throw();
                break;
            case 'chat': // Slack and Discord incoming webhooks
                $text = $this->fill($step['text'] ?? '', $payload);
                $this->http->post($step['url'], json_encode(['text' => $text, 'content' => $text]))->throw();
                break;
            case 'notify':
                foreach (Membership::with('user')->where('organization_id', $organization->id)->get() as $m) {
                    \App\Models\Notice::create(['user_id' => $m->user_id, 'event' => 'automation', 'title' => mb_substr($this->fill($step['title'] ?? 'Automation', $payload), 0, 250)]);
                }
                break;
            default:
                throw new \RuntimeException('Unknown step');
        }
    }
}
