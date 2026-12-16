<header>
    <div class="container nav-wrap">
        <a href="{{ route('home') }}" class="logo">
            @if(file_exists(public_path('images/logo.png')))
                <img src="{{ asset('images/logo.png') }}" alt="Laravel Logo" style="height: 24px; vertical-align: middle; margin-right: 8px;">
            @endif
            <span>LaravelNotes</span>
        </a>
        <nav>
            <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">Главная</a>
            <a href="{{ route('notes.page') }}" class="{{ request()->routeIs('notes.*') ? 'active' : '' }}">Заметки</a>
        </nav>
    </div>
</header>