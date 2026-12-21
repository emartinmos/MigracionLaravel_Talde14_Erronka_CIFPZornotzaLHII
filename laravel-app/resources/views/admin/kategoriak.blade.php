@extends('layouts.admin')

@section('title', 'Kategoriak · Administrazioa')
@section('header', 'Kategoriak')

@section('content')
<section
    data-orria="admin"
    x-data="{ editId: null, editIzena: '', editUrl: '' }"
    x-init="if (new URLSearchParams(window.location.search).get('berria') === '1') { $refs.berriaDialog.showModal(); }"
>
    <section data-txartela>
        <header>
            <div>
                <h2>Kategoriak</h2>
                <p>Erregistroetan erabiliko diren sailkapen-etiketak</p>
            </div>
            <menu>
                <button type="button" data-botoia="nagusia" @click="$refs.berriaDialog.showModal()">
                    + Kategoria berria
                </button>
            </menu>
        </header>
    </section>

    <div data-sarea="kategoriak">
        @foreach($kategoriak as $kat)
            <article>
                <header>
                    <h3>{{ $kat->izena }}</h3>
                    <span data-egoera="irekita">{{ $kat->artikuluak_count }} artikulu</span>
                </header>
                <footer>
                    <button
                        type="button"
                        data-botoia="bigarrena"
                        @click="editId={{ $kat->id_kategoria }}; editIzena={{ Js::from($kat->izena) }}; editUrl={{ Js::from(route('admin.kategoriak.update', $kat->id_kategoria)) }}; $refs.editDialog.showModal()"
                    >
                        Editatu
                    </button>
                    <form method="POST" action="{{ route('admin.kategoriak.destroy', $kat->id_kategoria) }}" @submit="if(!confirm('{{ __('app.common.confirm_delete') }}')) $event.preventDefault()">
                        @csrf
                        @method('DELETE')
                        <button type="submit" data-botoia="arriskua" :disabled="!online">Ezabatu</button>
                    </form>
                </footer>
            </article>
        @endforeach
    </div>

    <dialog data-modala x-ref="berriaDialog">
        <article>
            <header>
                <h3>Kategoria berria</h3>
                <button type="button" @click="$refs.berriaDialog.close()">&times;</button>
            </header>
            <div>
                <form
                    method="POST"
                    action="{{ route('admin.kategoriak.store') }}"
                    data-inprimakia
                    @submit="handleOfflineForm($event, 'kategoria.create', null, () => $refs.berriaDialog.close())"
                >
                    @csrf
                    <fieldset data-zutabeak="1">
                        <legend>Bete kategoriaren izena</legend>
                        <label>
                            Kategoriaren izena *
                            <input type="text" name="izena" placeholder="Adib.: Giltzak" required maxlength="50">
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
                <h3>Kategoria editatu</h3>
                <button type="button" @click="$refs.editDialog.close()">&times;</button>
            </header>
            <div>
                <form method="POST" :action="editUrl" data-inprimakia>
                    @csrf
                    @method('PUT')
                    <fieldset data-zutabeak="1">
                        <legend>Aldatu kategoriaren izena</legend>
                        <label>
                            Kategoriaren izena *
                            <input type="text" name="izena" x-model="editIzena" required maxlength="50">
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
