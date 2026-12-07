@extends('layouts.admin')

@section('header_title', 'New Article')

@section('content')
  <form action="{{ route('admin.articles.store') }}" method="POST" enctype="multipart/form-data">
    @csrf
    @include('admin.articles._form')
  </form>
@endsection

@push('scripts')
<script>
  if (typeof initAdminQuill === 'function') {
    initAdminQuill();
  }
</script>
@endpush
