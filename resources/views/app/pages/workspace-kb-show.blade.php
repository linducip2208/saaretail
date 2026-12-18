@extends('app.layout')
@section('title', $article->title)
@section('content')
<div class="card">
<h2>{{ $article->title }}</h2>
<p class="mut">{{ $article->category }}</p>
<div style="white-space:pre-wrap">{{ $article->body }}</div>
<p><a href="{{ route('workspace.support') }}">← Kembali ke Support Center</a></p>
</div>
@endsection
