@extends('layouts.app')

@section('title', 'Panela · '.__('app.app_title'))
@section('header', __('app.nav.panela'))

@push('styles')
    <link rel="stylesheet" href="/css/pages/panela.css">
@endpush

@section('content')
<section data-orria="panela">
    <header>
        <h2>Egun on, {{ auth()->user()->izena }}</h2>
        <p>Gaur, {{ now()->format('d/m/Y') }}</p>
    </header>

    <section data-blokea="kpi" aria-label="Estatistikak">
        <article>
            <h3>BILTEGIAN</h3>
            <strong>{{ $kpi['biltegian'] }}</strong>
        </article>
        <article data-kolorea="abisua">
            <h3>ERREKLAMAZIO IREKIAK</h3>
            <strong>{{ $kpi['erreklamazio_irekiak'] }}</strong>
        </article>
        <article data-kolorea="abisua">
            <h3>IRAUNGITZEAR (30 EGUN)</h3>
            <strong>{{ $kpi['iraungitzear'] }}</strong>
        </article>
        <article data-kolorea="arriskua">
            <h3>IRAUNGITUAK</h3>
            <strong>{{ $kpi['iraungituak'] }}</strong>
        </article>
    </section>

    <div data-sarea="bi-zutabe">
        <section data-txartela>
            <header>
                <h2>Azken mugimenduak</h2>
            </header>
            <div data-taula>
                <table>
                    <thead>
                        <tr>
                            <th>Artikulua</th>
                            <th>Deskribapena</th>
                            <th>Langilea</th>
                            <th>Data</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($azkenMugimenduak as $m)
                            <tr>
                                <td><strong>{{ $m->id_artikulua ?? '—' }}</strong></td>
                                <td>{{ $m->deskribapena }}</td>
                                <td>{{ $m->langilea?->izenOsoa() ?? '—' }}</td>
                                <td>{{ $m->data?->format('Y-m-d H:i') ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4">{{ __('app.common.no_records') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section data-txartela>
            <header>
                <h2>Kategoriak</h2>
            </header>
            <div data-taula>
                <table>
                    <thead>
                        <tr>
                            <th>Kategoria</th>
                            <th>Biltegian</th>
                            <th>Guztira</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($kategoriaKopuruak as $k)
                            <tr>
                                <td><strong>{{ $k->izena }}</strong></td>
                                <td>{{ $k->biltegian_kop }}</td>
                                <td>{{ $k->guztira_kop }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3">{{ __('app.common.no_records') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</section>
@endsection
