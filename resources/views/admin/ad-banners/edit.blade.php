@extends('layouts.admin')

@section('header_title', 'Edit Advertisement Banner')

@section('content')
  <form action="{{ route('admin.ad-banners.update', $banner->id) }}" method="POST" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    @include('admin.ad-banners._form')
  </form>
@endsection
