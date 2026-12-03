<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sign in · Churpaw admin</title><meta name="robots" content="noindex,nofollow">
<link rel="stylesheet" href="{{ asset('css/fonts.css') }}">
<link rel="stylesheet" href="{{ asset('assets/admin/admin.css') }}"></head>
<body class="login">
<form class="card" method="post" action="{{ route('admin.login.store') }}">
  @csrf
  <a class="brand" href="{{ route('home') }}">CHURPAW</a>
  <p class="sub">Sign in to manage your website</p>
  @if(session('status'))<div class="note">{{ session('status') }}</div>@endif
  <label class="f">Email<input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" @error('email') aria-invalid="true" @enderror>@error('email')<span class="err">{{ $message }}</span>@enderror</label>
  <label class="f">Password<input type="password" name="password" required autocomplete="current-password">@error('password')<span class="err">{{ $message }}</span>@enderror</label>
  <label class="check"><input type="checkbox" name="remember" value="1"> Keep me signed in on this device</label>
  <button class="btn primary">Sign in</button>
</form>
</body></html>
