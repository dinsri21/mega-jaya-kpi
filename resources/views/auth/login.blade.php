@extends('layouts.guest')
@section('title', 'Masuk')

@section('content')
  <p class="text-xs font-semibold" style="letter-spacing: 1px;">SELAMAT DATANG KEMBALI</p>
  <h2 class="text-3xl font-semibold" style="margin-top: 14px;">Masuk ke ruang kerja</h2>
  <p class="text-sm text-muted" style="margin-top: 6px;">Gunakan Nomor ID dan password Anda untuk melanjutkan.</p>

  @if(session('status'))
    <div class="alert alert-success" style="margin-top: 16px; margin-bottom: 0;">{{ session('status') }}</div>
  @endif
  @if($errors->any())
    <div class="alert alert-danger" style="margin-top: 16px; margin-bottom: 0;">{{ $errors->first() }}</div>
  @endif

  <form action="{{ route('login.post') }}" method="POST" style="margin-top: 24px;">
    @csrf
    <div class="form-group">
      <label class="form-label" for="nik">Nomor ID</label>
      <input type="text" id="nik" name="nik" class="form-control" value="{{ old('nik') }}" placeholder="Contoh: ADM123456" required autofocus>
    </div>

    <div class="form-group">
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
        <label class="form-label" for="password" style="margin-bottom: 0;">Kata Sandi</label>
        <a href="{{ route('password.request') }}" class="text-xs font-semibold" style="text-decoration: underline;">Lupa Password?</a>
      </div>
      <div class="password-wrapper">
        <input type="password" id="password" name="password" class="form-control" placeholder="••••••••" required>
        @include('auth._eye-toggle')
      </div>
    </div>

    <button type="submit" class="btn btn-primary btn-block" style="margin-top: 22px; padding: 14px;">
      Masuk ke akun &nbsp;→
    </button>
  </form>
@endsection
