<?php

namespace App\Services;

use App\Models\ModerationAction;
use App\Models\Profile;
use App\Models\Report;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class Moderation
{
    public const ACTIONS = ['note', 'dismiss', 'escalate', 'restrict', 'suspend_profile', 'suspend_user'];

    public function __construct(private Audit $audit) {}

    public function act(string $action, User $moderator, ?Profile $profile, ?Report $report, ?string $note, ?int $days = null): ModerationAction
    {
        return DB::transaction(function () use ($action, $moderator, $profile, $report, $note, $days) {
            $target = null;
            if ($action === 'suspend_user' && $profile) {
                $target = User::whereIn('id', $profile->organization->memberships()->pluck('user_id'))
                    ->where('is_super_admin', false)->orderBy('id')->first();
                $target?->forceFill(['suspended_at' => now()])->save();
            }
            if (in_array($action, ['restrict', 'suspend_profile', 'suspend_user'], true)) {
                $profile?->update(['suspended_at' => now()]);
            }
            if ($report) {
                $report->update(match ($action) {
                    'note' => [],
                    'dismiss' => ['status' => 'dismissed'],
                    'escalate' => ['status' => 'escalated', 'level' => min(3, $report->level + 1)],
                    default => ['status' => 'resolved'],
                });
            }
            $entry = ModerationAction::create([
                'report_id' => $report?->id, 'profile_id' => $profile?->id, 'user_id' => $moderator->id,
                'target_user_id' => $target?->id, 'action' => $action, 'note' => $note,
                'expires_at' => $action === 'restrict' ? now()->addDays($days ?: 7) : null,
            ]);
            $this->audit->log('audit', "moderation.$action", ['profile' => $profile?->id, 'report' => $report?->id]);

            return $entry;
        });
    }

    public function revert(ModerationAction $action): void
    {
        DB::transaction(function () use ($action) {
            $action->update(['reverted_at' => now()]);
            $still = ModerationAction::where('profile_id', $action->profile_id)->whereNull('reverted_at')
                ->whereIn('action', ['restrict', 'suspend_profile', 'suspend_user'])->exists();
            if (! $still) {
                Profile::withoutGlobalScope('tenant')->whereKey($action->profile_id)->update(['suspended_at' => null]);
            }
            $action->target?->forceFill(['suspended_at' => null])->save();
            $this->audit->log('audit', 'moderation.reverted', ['action' => $action->id]);
        });
    }

    public function expire(): void
    {
        ModerationAction::whereNull('reverted_at')->whereNotNull('expires_at')->where('expires_at', '<', now())
            ->get()->each(fn ($a) => $this->revert($a));
    }
}
