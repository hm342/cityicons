@extends('layouts.admin')

@section('header_title', 'Create Custom Role')

@section('content')

  <div class="card">
    <div class="card-header">
      <div>
        <h2 class="card-title">Define New Custom Role</h2>
        <div class="form-text">Choose exact permissions and optional city restrictions (e.g. a dedicated Mumbai Administrator).</div>
      </div>
      <a href="{{ route('admin.roles.index') }}" class="btn btn-secondary btn-sm">
        <i class="fa-solid fa-arrow-left"></i> Back to Roles
      </a>
    </div>

    <form action="{{ route('admin.roles.store') }}" method="POST">
      @csrf
      @include('admin.roles._form')

      <div style="margin-top:26px; display:flex; gap:12px;">
        <button type="submit" class="btn btn-primary" style="padding:11px 24px;">
          <i class="fa-solid fa-check"></i> Save Custom Role
        </button>
        <a href="{{ route('admin.roles.index') }}" class="btn btn-secondary">Cancel</a>
      </div>
    </form>
  </div>

@endsection
