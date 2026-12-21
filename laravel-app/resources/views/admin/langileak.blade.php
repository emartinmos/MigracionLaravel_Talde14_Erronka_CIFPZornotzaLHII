@extends('layouts.admin')

@section('title', 'Langileak · Administrazioa')
@section('header', 'Langileak')

@section('content')
<section
    data-orria="inbentarioa"
    x-data="langileakPage({{ Js::from($langileJson) }}, {{ (int) $currentUserId }})"
    x-init="if (new URLSearchParams(window.location.search).get('berria') === '1') { $refs.berriaDialog.showModal(); }"
>
    <section data-txartela>
        <header>
            <div>
                <h2>Langileen kudeaketa</h2>
                <p x-text="filtered.length + ' langile'"></p>
            </div>
            <menu>
                <button type="button" data-botoia="nagusia" :disabled="!online" @click="$refs.berriaDialog.showModal()">
                    + Langilea gehitu
                </button>
            </menu>
        </header>

        <form data-iragazkia @submit.prevent>
            <input type="search" x-model="bilaketa" placeholder="Bilatu langilea..." aria-label="Bilatu langilea">
            <select x-model="rolaFiltro" aria-label="Rola">
                <option value="">Rol guztiak</option>
                @foreach($rolak as $rol)
                    <option value="{{ $rol->deskribapena }}">{{ $rol->deskribapena }}</option>
                @endforeach
            </select>
        </form>

        <div data-taula>
            <table>
                <thead>
                    <tr>
                        <th>Langilea</th>
                        <th>Erabiltzailea</th>
                        <th>Rola</th>
                        <th>Egoera</th>
                        <th>Ekintzak</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="l in filtered" :key="l.id">
                        <tr>
                            <td><strong x-text="l.izen_osoa"></strong></td>
                            <td x-text="l.erabiltzailea"></td>
                            <td x-text="l.rola"></td>
                            <td><span data-egoera="aktibo">Aktibo</span></td>
                            <td>
                                <menu>
                                    <button type="button" data-botoia="bigarrena" :disabled="!online" @click="irekiEditatu(l)">
                                        Editatu
                                    </button>
                                    <template x-if="l.id !== currentUserId">
                                        <form method="POST" :action="l.delete_url" @submit="if(!confirm('{{ __('app.common.confirm_delete') }}')) $event.preventDefault()">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" data-botoia="arriskua" :disabled="!online">Ezabatu</button>
                                        </form>
                                    </template>
                                </menu>
                            </td>
                        </tr>
                    </template>
                    <tr x-show="filtered.length === 0">
                        <td colspan="5">{{ __('app.common.no_records') }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <dialog data-modala x-ref="berriaDialog">
        <article>
            <header>
                <h3>Langile berria</h3>
                <button type="button" @click="$refs.berriaDialog.close()">&times;</button>
            </header>
            <div>
                <form method="POST" action="{{ route('admin.langileak.store') }}" data-inprimakia>
                    @csrf
                    <fieldset>
                        <legend>Bete langile berriaren datuak</legend>
                        <label>
                            Izena *
                            <input type="text" name="izena" required maxlength="50">
                        </label>
                        <label>
                            Abizena *
                            <input type="text" name="abizena" required maxlength="50">
                        </label>
                        <label>
                            Erabiltzaile izena *
                            <input type="text" name="erabiltzailea" required maxlength="50">
                        </label>
                        <label>
                            Rola *
                            <select name="id_rola" required>
                                <option value="">Hautatu rola...</option>
                                @foreach($rolak as $rol)
                                    <option value="{{ $rol->id_rola }}">{{ $rol->deskribapena }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>
                            Pasahitza * (gutxienez 10 karaktere, letrak eta zenbakiak)
                            <input type="password" name="pasahitza" required minlength="10">
                        </label>
                        <label>
                            Pasahitza berretsi *
                            <input type="password" name="pasahitza_confirmation" required minlength="10">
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

    <dialog data-modala x-ref="editatuDialog">
        <article>
            <header>
                <h3>Langilea editatu</h3>
                <button type="button" @click="$refs.editatuDialog.close()">&times;</button>
            </header>
            <div>
                <form method="POST" :action="editTarget?.update_url" data-inprimakia x-show="editTarget">
                    @csrf
                    @method('PUT')
                    <fieldset>
                        <legend>Aldatu langilearen datuak</legend>
                        <label>
                            Izena *
                            <input type="text" name="izena" :value="editTarget?.izena" required maxlength="50">
                        </label>
                        <label>
                            Abizena *
                            <input type="text" name="abizena" :value="editTarget?.abizena" required maxlength="50">
                        </label>
                        <label>
                            Erabiltzaile izena *
                            <input type="text" name="erabiltzailea" :value="editTarget?.erabiltzailea" required maxlength="50">
                        </label>
                        <label>
                            Rola *
                            <select name="id_rola" :value="editTarget?.id_rola" required>
                                @foreach($rolak as $rol)
                                    <option value="{{ $rol->id_rola }}" :selected="editTarget && editTarget.id_rola == {{ $rol->id_rola }}">
                                        {{ $rol->deskribapena }}
                                    </option>
                                @endforeach
                            </select>
                        </label>
                        <label data-zabalera="osoa">
                            Pasahitz berria (hutsik utzi ez aldatzeko · gutxienez 10 karaktere, letrak eta zenbakiak)
                            <input type="password" name="pasahitza" placeholder="••••••••••" minlength="10">
                        </label>
                    </fieldset>
                    <footer>
                        <button type="button" data-botoia="bigarrena" @click="$refs.editatuDialog.close()">Utzi</button>
                        <button type="submit" data-botoia="nagusia">Eguneratu</button>
                    </footer>
                </form>
            </div>
        </article>
    </dialog>
</section>
@endsection

@push('scripts')
<script>
function langileakPage(items, currentUserId) {
    return {
        items,
        currentUserId,
        bilaketa: '',
        rolaFiltro: '',
        editTarget: null,
        get filtered() {
            const q = this.bilaketa.trim().toLowerCase();
            return this.items.filter(l => {
                const matchText = !q ||
                    l.izen_osoa.toLowerCase().includes(q) ||
                    l.erabiltzailea.toLowerCase().includes(q);
                const matchRola = !this.rolaFiltro || l.rola === this.rolaFiltro;
                return matchText && matchRola;
            });
        },
        irekiEditatu(l) {
            this.editTarget = { ...l };
            this.$refs.editatuDialog.showModal();
        }
    };
}
</script>
@endpush
