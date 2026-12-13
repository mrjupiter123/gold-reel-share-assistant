<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') · Gold Reel Share Assistant</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('app.css') }}">
    <script src="{{ asset('app.js') }}" defer></script>
</head>
<body>
    <header class="site-header">
        <div class="app-width header-inner">
            <a class="brand" href="{{ route(auth()->check() ? 'dashboard' : 'login') }}">
                <span class="brand-icon" aria-hidden="true">▶</span>
                <span>Gold Reel <small>Share Assistant</small></span>
            </a>
            @auth
                <nav class="main-nav" aria-label="Main">
                    <a @if(request()->routeIs('dashboard', 'reels.show')) aria-current="page" @endif href="{{ route('dashboard') }}">Dashboard</a>
                    <a @if(request()->routeIs('groups.*')) aria-current="page" @endif href="{{ route('groups.index') }}">Groups</a>
                    <a @if(request()->routeIs('reels.index')) aria-current="page" @endif href="{{ route('reels.index') }}">History</a>
                </nav>
                <form action="{{ route('logout') }}" method="post" class="signout">
                    @csrf
                    <button class="btn btn-outline-header btn-sm" type="submit">Sign out</button>
                </form>
            @endauth
        </div>
    </header>
    <main class="app-width main-content">
        @if (session('notice'))
            <div role="status" class="alert alert-success mb-4">{{ session('notice') }}</div>
        @endif
        @if ($errors->getBag('default')->any())
            <div role="alert" class="alert alert-danger mb-4">
                <ul class="mb-0">
                    @foreach ($errors->getBag('default')->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @yield('content')
    </main>
</body>
</html>
