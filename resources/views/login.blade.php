@extends('layout')
@section('title', 'Sign in')
@section('content')
    <div class="login-panel surface">
        <h1>Sign in</h1>
        <p class="text-secondary mb-4">Access your private Reel sharing dashboard.</p>
        <form method="post" action="{{ route('login') }}">
            @csrf
            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input id="email" name="email" value="{{ old('email') }}" type="email" class="form-control" autocomplete="username" required autofocus>
            </div>
            <div class="mb-4">
                <label for="password" class="form-label">Password</label>
                <input id="password" name="password" type="password" class="form-control" autocomplete="current-password" required>
            </div>
            <button type="submit" class="btn btn-gold w-100">Sign in</button>
        </form>
    </div>
@endsection
