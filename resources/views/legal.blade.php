<x-guest :title="__($title)" wide><div class="prose-lite text-sm">{!! $html ?: '<p>'.e(__('Der Betreiber hat diesen Text noch nicht hinterlegt.')).'</p>' !!}</div></x-guest>
