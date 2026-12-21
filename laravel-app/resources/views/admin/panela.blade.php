@extends('layouts.admin')

@section('title', 'Administrazio Panela · '.__('app.app_title'))
@section('header', 'Administrazio Panela')

@section('content')
<section data-orria="admin">
    <section data-blokea="kpi" aria-label="Admin estatistikak">
        <article>
            <h3>LANGILEAK</h3>
            <strong>{{ $kpi['langileak'] }}</strong>
        </article>
        <article data-kolorea="arrakasta">
            <h3>ARTIKULUAK</h3>
            <strong>{{ $kpi['artikuluak'] }}</strong>
        </article>
        <article data-kolorea="abisua">
            <h3>KATEGORIAK</h3>
            <strong>{{ $kpi['kategoriak'] }}</strong>
        </article>
        <article>
            <h3>KOKALEKUAK</h3>
            <strong>{{ $kpi['kokalekuak'] }}</strong>
        </article>
    </section>

    <div data-sarea="admin-panela">
        <section data-txartela>
            <header>
                <h2>Sistemaren egoera</h2>
                <menu>
                    <form method="POST" action="{{ route('admin.check-db') }}">
                        @csrf
                        <button type="submit" data-botoia="bigarrena" :disabled="!online">DB egiaztatu</button>
                    </form>
                </menu>
            </header>

            <dl>
                <div>
                    <dt>Datu-basearen konexioa</dt>
                    <dd>
                        @if($dbKonektatuta)
                            <span data-egoera="arrakasta">Konektatuta (MariaDB)</span>
                        @else
                            <span data-egoera="errorea">Deskonektatuta</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt>Azken babes-kopia</dt>
                    <dd>{{ $azkenKopia }}</dd>
                </div>
                <div>
                    <dt>Administratzaile aktiboa</dt>
                    <dd>{{ auth()->user()->izenOsoa() }}</dd>
                </div>
            </dl>
        </section>

        <section data-txartela>
            <header>
                <h2>Sarbide azkarrak</h2>
            </header>

            <menu data-lasterbideak>
                <a href="{{ route('admin.langileak.index') }}?berria=1" data-botoia="nagusia">+ Langile berria</a>
                <a href="{{ route('admin.kategoriak.index') }}?berria=1" data-botoia="nagusia">+ Kategoria berria</a>
                <form method="POST" action="{{ route('babes-kopia.store') }}">
                    @csrf
                    <button type="submit" data-botoia="bigarrena" :disabled="!online">&darr; Babes-kopia gorde</button>
                </form>
                <form method="POST" action="{{ route('babes-kopia.store') }}?download=1">
                    @csrf
                    <button type="submit" data-botoia="bigarrena" :disabled="!online">&darr; SQL deskargatu</button>
                </form>
            </menu>
        </section>
    </div>
</section>
@endsection
