{{-- Empty state CMS: menjelaskan GUNA modul + langkah pertama + CTA.
     Pemakaian: @include('app.partials.empty-cms', ['icon' => 'bi-file-earmark-text', 'title' => '...', 'body' => '...', 'steps' => [...], 'createUrl' => '...', 'createLabel' => '...']) --}}
@props(['icon' => 'bi-inbox', 'title' => 'Belum ada data', 'body' => '', 'steps' => [], 'createUrl' => null, 'createLabel' => 'Tambah baru'])
<div class="text-center text-muted py-5">
    <div class="mb-3"><i class="bi {{ $icon }}" style="font-size:2.2rem;opacity:.45"></i></div>
    <h6 class="text-heading">{{ $title }}</h6>
    @if($body)<p class="small mx-auto mb-3" style="max-width:520px">{{ $body }}</p>@endif
    @if(count($steps))
    <ol class="small text-start mx-auto mb-3" style="max-width:520px">
        @foreach($steps as $i => $s)<li class="mb-1"><strong>Langkah {{ $i + 1 }}:</strong> {{ $s }}</li>@endforeach
    </ol>
    @endif
    @if($createUrl)<a href="{{ $createUrl }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i>{{ $createLabel }}</a>@endif
</div>
