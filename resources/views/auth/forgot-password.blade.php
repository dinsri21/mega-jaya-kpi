@extends('layouts.guest')
@section('title', 'Lupa Password')

@section('content')
  <p class="text-xs font-semibold" style="letter-spacing: 1px;">PEMULIHAN AKUN</p>
  <h2 class="text-3xl font-semibold" style="margin-top: 14px;">Lupa Password</h2>
  <p class="text-sm text-muted" style="margin-top: 6px;">Masukkan email terdaftar untuk menerima tautan pengaturan ulang password.</p>

  @if(session('status'))
    <div class="alert alert-success" style="margin-top: 16px; margin-bottom: 0;">{{ session('status') }}</div>
  @endif
  @if($errors->any())
    <div class="alert alert-danger" style="margin-top: 16px; margin-bottom: 0;">{{ $errors->first() }}</div>
  @endif

  <form action="{{ route('password.email') }}" method="POST" style="margin-top: 24px;">
    @csrf
    <div class="form-group">
      <label class="form-label" for="email">Email</label>
      <input type="email" id="email" name="email" class="form-control" value="{{ old('email') }}" placeholder="nama@megajaya.co.id" required autofocus>
    </div>

    <button type="submit" class="btn btn-primary btn-block" style="padding: 14px;">
      Kirim Tautan Pemulihan
    </button>
    <a href="{{ route('login') }}" class="btn btn-outline btn-block" style="margin-top: 12px;">← Kembali ke Login</a>
  </form>
@endsection
