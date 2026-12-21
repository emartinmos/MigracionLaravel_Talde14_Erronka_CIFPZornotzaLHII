@extends('layouts.guest')

@section('title', __('app.auth.login_title').' · '.__('app.app_title'))

@section('content')
<main x-data="{ showForgot: false }">
    <aside>
        <img src="/img/bermeoko_udala_logotipoa_zuria.png" alt="Bermeoko Udala">
        <h1>Bermeoko Udala</h1>
        <p>{{ __('app.app_subtitle') }}</p>
        <small>v2.0 Laravel · &copy; {{ date('Y') }}</small>
    </aside>

    <section>
        <header>
            <h2>{{ __('app.auth.login_title') }}</h2>
            <p>{{ __('app.auth.login_subtitle') }}</p>
        </header>

        @if($errors->any())
            <section role="alert">
                <strong>{{ $errors->first() }}</strong>
            </section>
        @endif

        <form method="POST" action="{{ route('login.submit') }}">
            @csrf
            <label>
                {{ __('app.auth.username') }}
                <input
                    type="text"
                    name="erabiltzailea"
                    value="{{ old('erabiltzailea') }}"
                    placeholder="admin"
                    autocomplete="username"
                    required
                    autofocus
                >
            </label>

            <label>
                {{ __('app.auth.password') }}
                <input
                    type="password"
                    name="pasahitza"
                    placeholder="••••••••"
                    autocomplete="current-password"
                    required
                >
            </label>

            <button type="submit" data-botoia="nagusia">{{ __('app.auth.submit') }}</button>
        </form>

        <footer>
            <button type="button" @click="$refs.forgotDialog.showModal()">{{ __('app.auth.forgot') }}</button>
            <a href="{{ route('locale.switch', app()->getLocale() === 'eu' ? 'es' : 'eu') }}">
                {{ app()->getLocale() === 'eu' ? 'Castellano' : 'Euskara' }}
            </a>
        </footer>
    </section>

    <dialog data-modala x-ref="forgotDialog">
        <article>
            <header>
                <h3>{{ __('app.auth.forgot') }}</h3>
                <button type="button" @click="$refs.forgotDialog.close()">&times;</button>
            </header>
            <div>
                <p>{{ __('app.auth.forgot_info') }}</p>
            </div>
            <footer>
                <button type="button" data-botoia="nagusia" @click="$refs.forgotDialog.close()">{{ __('app.common.close') }}</button>
            </footer>
        </article>
    </dialog>
</main>
@endsection
