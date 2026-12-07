@extends('layouts.admin')

@section('header_title', 'Edit Media Kit')

@section('content')
  <form action="{{ route('admin.media-kits.update', $kit->id) }}" method="POST" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    @include('admin.media-kits._form', ['kit' => $kit])
  </form>
@endsection
