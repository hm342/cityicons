@extends('layouts.admin')

@section('header_title', 'New Advertisement Banner')

@section('content')
  <form action="{{ route('admin.ad-banners.store') }}" method="POST" enctype="multipart/form-data">
    @csrf
    @include('admin.ad-banners._form')
  </form>
@endsection
