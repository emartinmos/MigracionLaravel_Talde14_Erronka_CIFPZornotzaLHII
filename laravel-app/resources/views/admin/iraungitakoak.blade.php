@extends('layouts.admin')

@section('title', 'Iraungitako Artikuluak · Administrazioa')
@section('header', 'Iraungitako Artikuluak')

@section('content')
<section data-orria="admin">
    <section data-txartela>
        <header>
            <div>
                <h2>Iraungitako Artikuluak</h2>
                <p>Bi urte igaro dira eta jabeak ez du aldarrikatu. Aurkitzaileari edo erakundeari eskaini.</p>
            </div>
        </header>

        <div data-taula>
            <table>
                <thead>
                    <tr>
                        <th>Kodea</th>
                        <th>Izena</th>
                        <th>Sarrera</th>
                        <th>Aurkitzailea</th>
                        <th>Telefonoa</th>
                        <th>Emaila</th>
                        <th>Egoera</th>
                        <th>Ekintzak</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($iraungituak as $art)
                        <tr>
                            <td><strong>{{ $art->id_artikulua }}</strong></td>
                            <td>{{ $art->a_izena }}</td>
                            <td>{{ $art->sarrera_data?->format('Y-m-d') ?? '—' }}</td>
                            <td>{{ $art->aurkitzailea?->izenOsoa() ?? '—' }}</td>
                            <td>{{ $art->aurkitzailea?->telefonoa ?? '—' }}</td>
                            <td>{{ $art->aurkitzailea?->emaila ?? '—' }}</td>
                            <td><span data-egoera="iraungita">Iraungita</span></td>
                            <td>
                                <menu>
                                    <a
                                        href="{{ route('emanaldia.create', ['iraungitakoa' => $art->id_artikulua, 'mota' => 'pertsona']) }}"
                                        data-botoia="nagusia"
                                    >
                                        Aurkitzaileari eskaini
                                    </a>
                                    <a
                                        href="{{ route('emanaldia.create', ['iraungitakoa' => $art->id_artikulua, 'mota' => 'erakundea']) }}"
                                        data-botoia="bigarrena"
                                    >
                                        Erakundeari eman
                                    </a>
                                </menu>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">Une honetan ez dago iraungitako artikulurik.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</section>
@endsection
