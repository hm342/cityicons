@extends('layouts.admin')

@section('header_title', 'Edit Article: ' . Str::limit($article->title, 36))

@section('content')
  <form action="{{ route('admin.articles.update', $article->id) }}" method="POST" enctype="multipart/form-data">
    @csrf
    @method('PUT')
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
