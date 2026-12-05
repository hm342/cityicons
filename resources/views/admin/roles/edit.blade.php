@extends('layouts.admin')

@section('header_title', 'Configure Role: ' . $role->name)

@section('content')

  <div class="card">
    <div class="card-header">
      <div>
        <h2 class="card-title">Edit Role Permissions &amp; City Scope</h2>
        <div class="form-text">Changes immediately apply to all {{ $role->users()->count() }} assigned user(s).</div>
      </div>
      <a href="{{ route('admin.roles.index') }}" class="btn btn-secondary btn-sm">
        <i class="fa-solid fa-arrow-left"></i> Back to Roles
      </a>
    </div>

    <form action="{{ route('admin.roles.update', $role->id) }}" method="POST">
      @csrf
      @method('PUT')
      @include('admin.roles._form')

      <div style="margin-top:26px; display:flex; gap:12px;">
        <button type="submit" class="btn btn-primary" style="padding:11px 24px;">
          <i class="fa-solid fa-check"></i> Update Role Controls
        </button>
        <a href="{{ route('admin.roles.index') }}" class="btn btn-secondary">Cancel</a>
      </div>
    </form>
  </div>

@endsection
