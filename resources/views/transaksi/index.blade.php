@extends('layouts.app')

@section('title', 'Transaksi')

@section('content')
  @if($tab === 'peminjaman')
    @include('transaksi.partials.peminjaman')
  @elseif($tab === 'pengembalian')
    @include('transaksi.partials.pengembalian')
  @else
    @include('transaksi.partials.denda')
  @endif
@endsection