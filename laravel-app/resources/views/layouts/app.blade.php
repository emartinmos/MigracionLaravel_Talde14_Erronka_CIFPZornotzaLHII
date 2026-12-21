<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#3457D5">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('app.app_title'))</title>
    <link rel="manifest" href="/manifest.json">
    <link rel="icon" type="image/png" href="/icons/icon-192.png">
    <link rel="stylesheet" href="/css/variables.css">
    <link rel="stylesheet" href="/css/layout.css">
    <link rel="stylesheet" href="/css/components.css">
    @stack('styles')
    <script src="/js/offline-db.js"></script>
    <script src="/js/offline-sync.js"></script>
    <script defer src="/js/vendor/alpine.min.js"></script>
</head>
@php
    /** @var \App\Models\Langilea $erabiltzailea */
    $erabiltzailea = auth()->user();
    $erabiltzailea?->loadMissing('rola');
@endphp
<body data-diseinua="app" x-data="offlineShell()">
    <aside :data-irekita="menuIrekita ? 'true' : 'false'">
        <header>
            <img src="/img/bermeoko_udala_logotipoa.jpeg" alt="Bermeoko Udala">
            <div>
                <strong>Bermeoko Udala</strong>
                <small>{{ __('app.nav.management') }}</small>
            </div>
        </header>

        <nav aria-label="Kudeaketa menua">
            <a href="{{ route('panela') }}" @if(request()->routeIs('panela')) aria-current="page" @endif>
                {{ __('app.nav.panela') }}
            </a>
            <a href="{{ route('inbentarioa.index') }}" @if(request()->routeIs('inbentarioa.*')) aria-current="page" @endif>
                {{ __('app.nav.inbentarioa') }}
            </a>
            <a href="{{ route('erregistroa.create') }}" @if(request()->routeIs('erregistroa.*')) aria-current="page" @endif>
                {{ __('app.nav.erregistroa') }}
            </a>

            @if($erabiltzailea?->canManageOperations())
                <a href="{{ route('erreklamazioak.index') }}" @if(request()->routeIs('erreklamazioak.*')) aria-current="page" @endif>
                    {{ __('app.nav.erreklamazioak') }}
                </a>
                <a href="{{ route('emanaldia.create') }}" @if(request()->routeIs('emanaldia.*')) aria-current="page" @endif>
                    {{ __('app.nav.emanaldia') }}
                </a>
                <a href="{{ route('galdu-dabenak.index') }}" @if(request()->routeIs('galdu-dabenak.*')) aria-current="page" @endif>
                    {{ __('app.nav.galdu_dabenak') }}
                </a>
                <hr>
                <form method="POST" action="{{ route('babes-kopia.store') }}">
                    @csrf
                    <button type="submit" :disabled="!online" :title="!online ? '{{ __('app.offline.online_only') }}' : ''">
                        {{ __('app.nav.babes_kopia') }}
                    </button>
                </form>
            @endif
        </nav>

        <footer>
            @if($erabiltzailea?->isAdmin())
                <a href="{{ route('admin.panela') }}">{{ __('app.nav.switch_admin') }}</a>
            @endif

            <div>
                <span>{{ $erabiltzailea?->inicialak() ?? '??' }}</span>
                <div>
                    <strong>{{ $erabiltzailea?->izenOsoa() }}</strong>
                    <small>{{ $erabiltzailea?->rolaIzena() }}</small>
                </div>
            </div>

            <menu>
                <a href="{{ route('locale.switch', app()->getLocale() === 'eu' ? 'es' : 'eu') }}">
                    {{ app()->getLocale() === 'eu' ? 'ES' : 'EU' }}
                </a>
                <form method="POST" action="{{ route('logout') }}" @submit="handleLogout($event)">
                    @csrf
                    <button type="submit">{{ __('app.nav.logout') }}</button>
                </form>
            </menu>
        </footer>
    </aside>

    <div>
        <header>
            <div>
                <button type="button" @click="menuIrekita = !menuIrekita" aria-label="Menua">&#9776;</button>
                <h1>@yield('header', __('app.nav.panela'))</h1>
            </div>

            <aside>
                <span :data-konexioa="online ? 'online' : 'offline'" x-text="online ? '{{ __('app.offline.online') }}' : 'Offline'"></span>
                <button type="button" x-cloak x-show="pendingCount > 0" @click="openSyncModal()" x-text="syncing ? '{{ __('app.offline.syncing') }}' : (pendingCount + ' {{ __('app.offline.pending_sync') }}')"></button>
                <button type="button" x-cloak x-show="online && pendingCount > 0 && !syncing" @click="syncNow()">
                    {{ __('app.offline.sync_now') }}
                </button>
            </aside>
        </header>

        <section data-barra="offline" x-cloak x-show="!online">
            <span>{{ __('app.offline.offline_banner') }}</span>
            <strong x-show="pendingCount > 0" x-text="pendingCount + ' {{ __('app.offline.pending_sync') }}'"></strong>
        </section>

        <main>
            @if($errors->any())
                <section role="alert">
                    <strong>Datuak egiaztatu behar dira:</strong>
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @yield('content')
        </main>
    </div>

    <aside role="status" aria-live="polite">
        @if(session('toast_arrakasta'))
            <output data-mota="arrakasta" x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)">
                <span>{{ session('toast_arrakasta') }}</span>
            </output>
        @endif
        @if(session('toast_errorea'))
            <output data-mota="errorea" x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 7000)">
                <span>{{ session('toast_errorea') }}</span>
            </output>
        @endif
        <template x-for="t in toasts" :key="t.id">
            <output :data-mota="t.type">
                <span x-text="t.message"></span>
            </output>
        </template>
    </aside>

    <dialog data-modala x-ref="syncDialog">
        <article>
            <header>
                <h3>Offline sinkronizazio-ilara</h3>
                <button type="button" @click="$refs.syncDialog.close()">&times;</button>
            </header>
            <div>
                <p x-show="queueItems.length === 0">Ez dago sinkronizatzeko eragiketarik.</p>
                <div data-taula x-show="queueItems.length > 0">
                    <table>
                        <thead>
                            <tr>
                                <th>Ekintza</th>
                                <th>Egoera</th>
                                <th>Xehetasuna</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="item in queueItems" :key="item.id">
                                <tr>
                                    <td x-text="item.action"></td>
                                    <td>
                                        <span :data-egoera="item.status === 'failed' ? 'errorea' : 'irekita'" x-text="item.status"></span>
                                    </td>
                                    <td x-text="item.error || item.summary || '—'"></td>
                                    <td>
                                        <button type="button" data-botoia="arriskua" @click="removeQueueItem(item.id)">Baztertu</button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
            <footer>
                <button type="button" data-botoia="bigarrena" @click="$refs.syncDialog.close()">Itxi</button>
                <button type="button" data-botoia="nagusia" :disabled="!online || syncing || queueItems.length === 0" @click="syncNow()">
                    {{ __('app.offline.sync_now') }}
                </button>
            </footer>
        </article>
    </dialog>

    @stack('scripts')
</body>
</html>
