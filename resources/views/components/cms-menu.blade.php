@props(['location' => 'header', 'class' => '', 'linkClass' => ''])
@php
    $cmsMenuItems = collect();
    try {
        $cmsOn = \App\Models\SystemSetting::getBool('cms_enabled', true);
    } catch (\Throwable $e) {
        $cmsOn = false;
    }
    if ($cmsOn ?? false) {
        $cmsMenu = \App\Models\CmsMenu::where('location', $location)->first();
        if ($cmsMenu) {
            $cmsMenuItems = $cmsMenu->rootItems()->with('children')->get();
        }
    }
@endphp
@if($cmsMenuItems->isNotEmpty())
<nav class="{{ $class }}" aria-label="Menu {{ $location }}">
    @foreach($cmsMenuItems as $item)
    <a href="{{ $item->url }}" @if($item->target === '_blank') target="_blank" rel="noopener" @endif class="{{ $linkClass }}">{{ $item->label }}</a>
    @if($item->children->isNotEmpty())
    <span class="{{ $linkClass }} d-inline-flex gap-2 flex-wrap">
        @foreach($item->children as $child)
        <a href="{{ $child->url }}" @if($child->target === '_blank') target="_blank" rel="noopener" @endif class="{{ $linkClass }}">{{ $child->label }}</a>
        @endforeach
    </span>
    @endif
    @endforeach
</nav>
@else
{{ $slot }}
@endif
