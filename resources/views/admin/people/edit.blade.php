@extends('layouts.admin')

@section('header_title', 'Edit Profile: ' . Str::limit($person->name, 36))

@section('content')
  <form action="{{ route('admin.people.update', $person->id) }}" method="POST" enctype="multipart/form-data">
    @csrf
    @method('PUT')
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
