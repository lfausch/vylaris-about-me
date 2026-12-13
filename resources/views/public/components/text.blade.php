<div class="{{ ['left' => '', 'center' => 'center', 'right' => 'right'][$c['align']] }}">
    @if($c['heading'])<h2>{{ $c['heading'] }}</h2>@endif
    {!! \Illuminate\Support\Str::markdown($c['body'], ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
</div>
