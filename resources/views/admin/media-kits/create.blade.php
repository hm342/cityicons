@extends('layouts.admin')

@section('header_title', 'Add Media Kit')

@section('content')
  <form action="{{ route('admin.media-kits.store') }}" method="POST" enctype="multipart/form-data">
    @csrf
    @include('admin.media-kits._form')
  </form>
@endsection
