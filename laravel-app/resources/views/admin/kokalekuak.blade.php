@extends('layouts.admin')

@section('title', 'Kokalekuak · Administrazioa')
@section('header', 'Kokalekuak')

@section('content')
<section
    data-orria="admin"
    x-data="{ editUrl: '', editArmairua: '', editApala: '', editBha: false }"
>
    <section data-txartela>
        <header>
            <div>
                <h2>Armairu eta apalen egitura</h2>
                <p>Biltegiko apal bakoitzaren edukiera</p>
            </div>
            <menu>
                <button type="button" data-botoia="nagusia" @click="$refs.berriaDialog.showModal()">
                    + Apal berria
                </button>
            </menu>
        </header>

        <div data-taula>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Armairua</th>
                        <th>Apala</th>
                        <th>Artikuluak</th>
                        <th>Mota</th>
                        <th>Ekintzak</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($kokalekuak as $kok)
                        <tr>
                            <td><strong>{{ $kok->id_kokalekua }}</strong></td>
                            <td>{{ $kok->armairua }}</td>
                            <td>{{ $kok->apala ?? '—' }}</td>
                            <td>{{ $kok->artikuluak_count }}</td>
                            <td>
                                @if($kok->bha_da)
                                    <span data-egoera="irekita">BHA (Bolumen handikoa)</span>
                                @else
                                    <span data-egoera="neutroa">Arrunta</span>
                                @endif
                            </td>
                            <td>
                                <menu>
                                    <button
                                        type="button"
                                        data-botoia="bigarrena"
                                        @click="editUrl={{ Js::from(route('admin.kokalekuak.update', $kok->id_kokalekua)) }}; editArmairua={{ Js::from($kok->armairua) }}; editApala={{ Js::from($kok->apala ?? '') }}; editBha={{ $kok->bha_da ? 'true' : 'false' }}; $refs.editDialog.showModal()"
                                    >
                                        Editatu
                                    </button>
                                    <form method="POST" action="{{ route('admin.kokalekuak.destroy', $kok->id_kokalekua) }}" @submit="if(!confirm('{{ __('app.common.confirm_delete') }}')) $event.preventDefault()">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" data-botoia="arriskua" :disabled="!online">Ezabatu</button>
                                    </form>
                                </menu>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <dialog data-modala x-ref="berriaDialog">
        <article>
            <header>
                <h3>Apal berria</h3>
                <button type="button" @click="$refs.berriaDialog.close()">&times;</button>
            </header>
            <div>
                <form
                    method="POST"
                    action="{{ route('admin.kokalekuak.store') }}"
                    data-inprimakia
                    @submit="handleOfflineForm($event, 'kokalekua.create', null, () => $refs.berriaDialog.close())"
                >
                    @csrf
                    <fieldset>
                        <legend>Bete armairuaren eta apalaren datuak</legend>
                        <label>
                            Armairua *
                            <input type="text" name="armairua" placeholder="Adib.: F" required maxlength="50">
                        </label>
                        <label>
                            Apala
                            <input type="text" name="apala" placeholder="Adib.: 004" maxlength="50">
                        </label>
                        <label data-lerroa="horizontal" data-zabalera="osoa">
                            <input type="checkbox" name="bha_da" value="1">
                            Bolumen Handikoen Armairua (BHA)
                        </label>
                    </fieldset>
                    <footer>
                        <button type="button" data-botoia="bigarrena" @click="$refs.berriaDialog.close()">Utzi</button>
                        <button type="submit" data-botoia="nagusia">Gorde</button>
                    </footer>
                </form>
            </div>
        </article>
    </dialog>

    <dialog data-modala x-ref="editDialog">
        <article>
            <header>
                <h3>Kokalekua editatu</h3>
                <button type="button" @click="$refs.editDialog.close()">&times;</button>
            </header>
            <div>
                <form method="POST" :action="editUrl" data-inprimakia>
                    @csrf
                    @method('PUT')
                    <fieldset>
                        <legend>Aldatu kokalekuaren datuak</legend>
                        <label>
                            Armairua *
                            <input type="text" name="armairua" x-model="editArmairua" required maxlength="50">
                        </label>
                        <label>
                            Apala
                            <input type="text" name="apala" x-model="editApala" maxlength="50">
                        </label>
                        <label data-lerroa="horizontal" data-zabalera="osoa">
                            <input type="checkbox" name="bha_da" value="1" x-model="editBha">
                            Bolumen Handikoen Armairua (BHA)
                        </label>
                    </fieldset>
                    <footer>
                        <button type="button" data-botoia="bigarrena" @click="$refs.editDialog.close()">Utzi</button>
                        <button type="submit" data-botoia="nagusia">Eguneratu</button>
                    </footer>
                </form>
            </div>
        </article>
    </dialog>
</section>
@endsection
