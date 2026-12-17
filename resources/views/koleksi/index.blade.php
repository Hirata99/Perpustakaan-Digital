@extends('layouts.app')

@section('title', 'Koleksi')

@section('content')
  @if ($tab === 'buku')
    @include('koleksi.partials.buku')
  @elseif ($tab === 'ebook')
    @include('koleksi.partials.ebook')
  @endif
@endsection
