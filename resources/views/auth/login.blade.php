@extends('layouts.guest')
@section('title', 'Masuk')

@section('before-card')
  <div class="login-outside-head">
    <h2 class="login-outside-title">Selamat Datang<br>Kembali!</h2>
    <p class="login-outside-sub">Masuk ke ruang kerja untuk melanjutkan aktivitas Anda.</p>
  </div>
@endsection

@section('content')
  @if(session('status'))
    <div class="alert alert-success" style="margin-bottom: 16px;">{{ session('status') }}</div>
  @endif
  @if($errors->any())
    <div class="alert alert-danger" style="margin-bottom: 16px;">{{ $errors->first() }}</div>
  @endif

  <form action="{{ route('login.post') }}" method="POST">
    @csrf
    <div class="form-group">
      <label class="login-field-label" for="nik">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" style="color: var(--primary);"><path d="M4 4h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2zm4 4a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5zm-3 8.5c0 1 2 1.5 3 1.5s3-.5 3-1.5c0-.8-1.3-1.5-3-1.5s-3 .7-3 1.5zM14 9v2h5V9h-5zm0 4v2h5v-2h-5z"/></svg>
        <span>Nomor ID</span>
      </label>
      <div class="input-with-icon">
        <span class="input-icon-left">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M12 12c2.7 0 5-2.3 5-5s-2.3-5-5-5-5 2.3-5 5 2.3 5 5 5zm0 2c-3.3 0-10 1.7-10 5v3h20v-3c0-3.3-6.7-5-10-5z"/></svg>
        </span>
        <input type="text" id="nik" name="nik" class="form-control" value="{{ old('nik') }}" placeholder="Contoh: ADM123456" required autofocus>
      </div>
    </div>

    <div class="form-group">
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 7px;">
        <label class="login-field-label" for="password" style="margin-bottom: 0;">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" style="color: var(--primary);"><path d="M18 8h-1V6c0-2.8-2.2-5-5-5S7 3.2 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-9-2c0-1.7 1.3-3 3-3s3 1.3 3 3v2H9V6z"/></svg>
          <span>Kata Sandi</span>
        </label>
        <a href="{{ route('password.request') }}" class="text-xs font-semibold" style="text-decoration: underline;">Lupa Password?</a>
      </div>
      <div class="password-wrapper input-with-icon">
        <span class="input-icon-left">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M18 8h-1V6c0-2.8-2.2-5-5-5S7 3.2 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-9-2c0-1.7 1.3-3 3-3s3 1.3 3 3v2H9V6z"/></svg>
        </span>
        <input type="password" id="password" name="password" class="form-control" placeholder="••••••••" required>
        @include('auth._eye-toggle')
      </div>
    </div>

    <button type="submit" class="btn btn-primary btn-block login-submit-pill">
      Masuk ke Akun &nbsp;→
    </button>
  </form>
@endsection
