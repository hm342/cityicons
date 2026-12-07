@extends('layouts.admin')

@section('header_title', 'New Person Profile')

@section('content')
  <form action="{{ route('admin.people.store') }}" method="POST" enctype="multipart/form-data">
    @csrf
    @include('admin.people._form')
  </form>
@endsection

@push('scripts')
<script>
  if (typeof initAdminQuill === 'function') {
    initAdminQuill('#quill-editor', '#bio-input');
  }
</script>
@endpush
