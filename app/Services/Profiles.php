<?php

namespace App\Services;

use App\Models\ModerationRule;
use App\Models\Profile;
use App\Models\Report;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * profile_components is the working draft. Publishing freezes it into a
 * version; visitors only ever see the published version.
 */
class Profiles
{
    public function __construct(private Components $components, private Events $events) {}

    public function saveDraft(Profile $profile, array $components, array $design): void
    {
        DB::transaction(function () use ($profile, $components, $design) {
            $profile->update(['design' => $this->components->design($design)]);
            $profile->components()->delete();
            $seen = [];
            foreach (array_slice($components, 0, 100) as $raw) {
                $clean = $this->components->clean((array) $raw);
                if (! $clean || isset($seen[$clean['uid']])) {
                    continue;
                }
                unset($clean['starts_at']);
                $seen[$clean['uid']] = true;
                $profile->components()->create($clean + ['position' => count($seen) - 1]);
            }
        });
    }

    public function snapshot(Profile $profile): array
    {
        return [
            'title' => $profile->title,
            'design' => $profile->design ?? $this->components->design([]),
            'theme' => $profile->theme?->tokens ?? [],
            'components' => $profile->components()->get()
                ->map(fn ($c) => $c->only('uid', 'type', 'config', 'style', 'active'))->all(),
        ];
    }

    public function publish(Profile $profile, ?int $userId, bool $notify = true): void
    {
        if ($profile->suspended_at) {
            throw ValidationException::withMessages(['publish' => __('Dieses Profil ist gesperrt.')]);
        }
        $snapshot = $this->snapshot($profile);
        $this->moderate($profile, $snapshot);

        DB::transaction(function () use ($profile, $userId, $snapshot) {
            $number = (int) $profile->versions()->max('number') + 1;
            $version = $profile->versions()->create(['user_id' => $userId, 'number' => $number, 'snapshot' => $snapshot]);
            $profile->update(['published_version_id' => $version->id, 'published_at' => now()]);
        });

        // Onboarding publishes many pages at once, which nobody needs to be told about one by one.
        if ($notify) {
            $this->events->emit($profile->organization, 'profile.published', ['profile' => $profile->title, 'slug' => $profile->path()]);
        }
    }

    /** Puts an older version back into the draft. */
    public function restore(Profile $profile, array $snapshot): void
    {
        $this->saveDraft($profile, $snapshot['components'], $snapshot['design']);
    }

    /** Refuses blocked terms in content that is not a profile, such as company links. */
    public function ensureAllowed(array $content): void
    {
        $this->matches($content);
    }

    /** @return ModerationRule[] flagging rules that apply */
    private function matches(array $content): array
    {
        $text = mb_strtolower(json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $found = [];
        foreach (ModerationRule::all() as $rule) {
            if (! str_contains($text, mb_strtolower($rule->term))) {
                continue;
            }
            if ($rule->action === 'block') {
                throw ValidationException::withMessages(['publish' => __('Der Inhalt verstösst gegen die Richtlinien und kann nicht veröffentlicht werden.')]);
            }
            $found[] = $rule;
        }

        return $found;
    }

    private function moderate(Profile $profile, array $snapshot): void
    {
        foreach ($this->matches($snapshot) as $rule) {
            Report::firstOrCreate(
                ['profile_id' => $profile->id, 'status' => 'open', 'reason' => 'automatic'],
                ['details' => 'Rule: '.$rule->term],
            );
        }
    }
}
