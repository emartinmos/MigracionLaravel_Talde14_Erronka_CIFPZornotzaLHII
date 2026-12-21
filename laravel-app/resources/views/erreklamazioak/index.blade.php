@extends('layouts.app')

@section('title', 'Erreklamazioak · '.__('app.app_title'))
@section('header', __('app.nav.erreklamazioak'))

@push('styles')
    <link rel="stylesheet" href="/css/pages/erreklamazioak.css">
@endpush

@section('content')
<section
    data-orria="erreklamazioak"
    x-data="erreklamazioPage({{ Js::from($erreklamazioJson) }})"
    x-init="init()"
>
    <header>
        <nav aria-label="Erreklamazioen iragazkia">
            <button type="button" :aria-pressed="filtro === 'irekita'" @click="setFiltro('irekita')">
                Irekiak (<span x-text="countBy('irekita')"></span>)
            </button>
            <button type="button" :aria-pressed="filtro === 'baztertuta'" @click="setFiltro('baztertuta')">
                Baztertutak (<span x-text="countBy('baztertuta')"></span>)
            </button>
            <button type="button" :aria-pressed="filtro === 'ebatzita'" @click="setFiltro('ebatzita')">
                Egindak (<span x-text="countBy('ebatzita')"></span>)
            </button>
        </nav>

        <button type="button" data-botoia="nagusia" @click="$refs.berriaDialog.showModal()">
            + Erreklamazio berria
        </button>
    </header>

    <div data-banaketa="maisu-xehetasun">
        <aside>
            <template x-for="err in filtered" :key="err.id">
                <article
                    :aria-selected="selected && selected.id === err.id ? 'true' : 'false'"
                    @click="selected = err"
                >
                    <header>
                        <strong x-text="'E-' + err.id + ' · ' + err.jabea_osoa"></strong>
                        <span :data-egoera="err.egoera" x-text="err.egoera_testua"></span>
                    </header>
                    <p x-text="err.deskribapena"></p>
                    <p x-text="err.kategoria + ' · ' + err.data"></p>
                </article>
            </template>

            <section data-txartela x-show="filtered.length === 0">
                <p>{{ __('app.common.no_records') }}</p>
            </section>
        </aside>

        <section data-txartela x-show="selected">
            <header>
                <div>
                    <h2 x-text="selected ? ('Erreklamazioa E-' + selected.id) : ''"></h2>
                    <p x-text="selected ? (selected.kategoria + ' · ' + selected.data) : ''"></p>
                </div>
                <menu>
                    <template x-if="selected && selected.egoera === 'irekita' && !String(selected.id).startsWith('OFFLINE-')">
                        <a :href="selected.emanaldia_url" data-botoia="arrakasta">Ebatzi</a>
                    </template>
                    <template x-if="selected && selected.egoera === 'irekita' && !String(selected.id).startsWith('OFFLINE-')">
                        <form method="POST" :action="selected.egoera_url" @submit="handleOfflineForm($event, 'erreklamazioa.status', String(selected.id))">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="egoera" value="baztertuta">
                            <button type="submit" data-botoia="arriskua">Baztertu</button>
                        </form>
                    </template>
                    <template x-if="selected && selected.egoera === 'baztertuta' && !String(selected.id).startsWith('OFFLINE-')">
                        <form method="POST" :action="selected.egoera_url" @submit="handleOfflineForm($event, 'erreklamazioa.status', String(selected.id))">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="egoera" value="irekita">
                            <button type="submit" data-botoia="bigarrena">Berriro ireki</button>
                        </form>
                    </template>
                </menu>
            </header>

            <dl x-show="selected">
                <div>
                    <dt>Jabea</dt>
                    <dd x-text="selected?.jabea_osoa"></dd>
                </div>
                <div>
                    <dt>NAN</dt>
                    <dd x-text="selected?.jabea_nan"></dd>
                </div>
                <div>
                    <dt>Telefonoa</dt>
                    <dd x-text="selected?.telefonoa"></dd>
                </div>
                <div>
                    <dt>E-maila</dt>
                    <dd x-text="selected?.emaila"></dd>
                </div>
                <div>
                    <dt>Egoera</dt>
                    <dd>
                        <span :data-egoera="selected?.egoera" x-text="selected?.egoera_testua"></span>
                    </dd>
                </div>
                <div>
                    <dt>Erreklamazioaren deskribapena</dt>
                    <dd x-text="selected?.deskribapena"></dd>
                </div>
            </dl>

            <section data-bat-etortzeak x-show="selected">
                <h3>Bat-etortze posibleak biltegian</h3>
                <p x-show="!selected || selected.bateragarriak.length === 0">
                    Ez da bat-etortze posiblerik aurkitu biltegian une honetan.
                </p>
                <ul x-show="selected && selected.bateragarriak.length > 0">
                    <template x-for="art in (selected?.bateragarriak || [])" :key="art.id">
                        <li>
                            <div>
                                <strong x-text="art.id + ' — ' + art.izena"></strong>
                                <p x-text="art.deskribapena + ' (' + art.kokalekua + ' · ' + art.sarrera_data + ')'"></p>
                            </div>
                            <template x-if="selected && selected.egoera === 'irekita'">
                                <a :href="art.emanaldia_url" data-botoia="nagusia">Emanaldia</a>
                            </template>
                        </li>
                    </template>
                </ul>
            </section>
        </section>
    </div>

    <dialog data-modala x-ref="berriaDialog">
        <article>
            <header>
                <h3>Erreklamazio berria</h3>
                <button type="button" @click="$refs.berriaDialog.close()">&times;</button>
            </header>
            <div>
                <form
                    method="POST"
                    action="{{ route('erreklamazioak.store') }}"
                    data-inprimakia
                    @submit="handleOfflineForm($event, 'erreklamazioa.create', null, () => $refs.berriaDialog.close())"
                >
                    @csrf
                    <fieldset>
                        <legend>Pertsona datuak</legend>
                        <label>
                            NAN *
                            <input type="text" name="nan" placeholder="12345678A" required maxlength="15">
                        </label>
                        <label>
                            Izena *
                            <input type="text" name="izena" placeholder="Izena" required maxlength="100">
                        </label>
                        <label>
                            Abizena *
                            <input type="text" name="abizena" placeholder="Abizena" required maxlength="100">
                        </label>
                        <label>
                            Telefonoa
                            <input type="tel" name="telefonoa" placeholder="666 123 456" maxlength="20">
                        </label>
                        <label data-zabalera="osoa">
                            E-maila
                            <input type="email" name="emaila" placeholder="pertsona@mail.eus" maxlength="100">
                        </label>
                    </fieldset>

                    <fieldset data-zutabeak="1">
                        <legend>Erreklamazioaren xehetasunak</legend>
                        <label>
                            Kategoria *
                            <select name="id_kategoria" required>
                                <option value="">Hautatu kategoria...</option>
                                @foreach($kategoriak as $kat)
                                    <option value="{{ $kat->id_kategoria }}">{{ $kat->izena }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>
                            Galdu denaren deskribapena *
                            <textarea name="deskribapena" placeholder="Deskribatu galdu den objektua: kolorea, markak, ezaugarri bereziak..." required></textarea>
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
</section>
@endsection

@push('scripts')
<script>
function erreklamazioPage(initialItems) {
    return {
        items: initialItems,
        filtro: 'irekita',
        selected: null,
        async init() {
            if (!navigator.onLine && window.OfflineDB) {
                const snap = await window.OfflineDB.getSnapshot('erreklamazioak');
                if (Array.isArray(snap) && snap.length > 0) {
                    this.items = snap;
                }
            }
            this.selectFirst();
        },
        setFiltro(f) {
            this.filtro = f;
            this.selectFirst();
        },
        selectFirst() {
            const list = this.filtered;
            this.selected = list.length > 0 ? list[0] : null;
        },
        countBy(egoera) {
            return this.items.filter(i => i.egoera === egoera).length;
        },
        get filtered() {
            return this.items.filter(i => i.egoera === this.filtro);
        }
    };
}
</script>
@endpush
