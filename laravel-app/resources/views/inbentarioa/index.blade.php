@extends('layouts.app')

@section('title', 'Inbentarioa · '.__('app.app_title'))
@section('header', __('app.nav.inbentarioa'))

@push('styles')
    <link rel="stylesheet" href="/css/pages/inbentarioa.css">
@endpush

@section('content')
@php
    $canManage = auth()->user()?->canManageOperations();
@endphp
<section
    data-orria="inbentarioa"
    x-data="inbentarioPage({{ Js::from($artikuluJson) }}, {{ $canManage ? 'true' : 'false' }})"
    x-init="init()"
>
    @if(session('xml_emaitza'))
        @php $xmlRes = session('xml_emaitza'); @endphp
        <section role="alert" data-mota="abisua">
            <strong>XML inportazioaren emaitza: {{ $xmlRes['eguneratuak'] }} eguneratuta, {{ $xmlRes['saltaturak'] }} saltatuta</strong>
            <ul>
                @foreach(array_slice($xmlRes['mezuak'], 0, 12) as $mezua)
                    <li>{{ $mezua }}</li>
                @endforeach
            </ul>
        </section>
    @endif

    <section data-txartela>
        <header>
            <div>
                <h2>Inbentarioa</h2>
                <p x-text="filtered.length + ' artikulu erakusten'"></p>
            </div>
            @if($canManage)
                <menu>
                    <button type="button" data-botoia="bigarrena" :disabled="!online" @click="$refs.xmlDialog.showModal()">
                        &uarr; XML Inportatu
                    </button>
                    <form method="POST" action="{{ route('inbentarioa.xml.export') }}">
                        @csrf
                        <button type="submit" data-botoia="nagusia" :disabled="!online">
                            &darr; XML Exportatu
                        </button>
                    </form>
                </menu>
            @endif
        </header>

        <form data-iragazkia @submit.prevent>
            <input
                type="search"
                x-model="bilaketa"
                placeholder="Bilatu ID, izena edo deskribapena..."
                aria-label="Bilatu"
            >

            <select x-model="kategoria" aria-label="Kategoria">
                <option value="">Kategoria guztiak</option>
                @foreach($kategoriak as $kat)
                    <option value="{{ $kat->izena }}">{{ $kat->izena }}</option>
                @endforeach
            </select>

            <select x-model="egoera" aria-label="Egoera">
                <option value="">Egoera guztiak</option>
                <option value="aurkitua">Biltegian</option>
                <option value="bueltatua">Itzulita</option>
                <option value="iraungita">Iraungita</option>
                <option value="artxibatua">Artxibatua</option>
            </select>

            <button type="button" data-botoia="bigarrena" @click="garbitu()">Garbitu</button>
        </form>

        <div data-taula>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Izena</th>
                        <th>Deskribapena</th>
                        <th>Kategoria</th>
                        <th>Kokalekua</th>
                        <th>Sarrera</th>
                        <th>Egoera</th>
                        <th>Ekintzak</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="item in filtered" :key="item.id">
                        <tr>
                            <td><strong x-text="item.id"></strong></td>
                            <td x-text="item.izena"></td>
                            <td x-text="item.deskribapena"></td>
                            <td x-text="item.kategoria"></td>
                            <td x-text="item.kokalekua"></td>
                            <td x-text="item.sarrera_data"></td>
                            <td>
                                <span :data-egoera="item.egoera" x-text="item.egoera_testua"></span>
                            </td>
                            <td>
                                <menu>
                                    <button
                                        type="button"
                                        data-botoia="bigarrena"
                                        :disabled="!item.argazkia_url"
                                        @click="ikusiIrudia(item)"
                                    >
                                        Argazkia
                                    </button>
                                    <template x-if="canManage && !String(item.id).startsWith('OFFLINE-')">
                                        <a :href="item.edit_url" data-botoia="bigarrena">Editatu</a>
                                    </template>
                                    <template x-if="canManage && !String(item.id).startsWith('OFFLINE-')">
                                        <form method="POST" :action="item.delete_url" @submit="if(!confirm('{{ __('app.common.confirm_delete') }}')) $event.preventDefault()">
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
                        <td colspan="8">{{ __('app.common.no_records') }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <dialog data-modala x-ref="photoDialog">
        <article>
            <header>
                <h3 x-text="selectedPhoto ? (selectedPhoto.id + ' — ' + selectedPhoto.izena) : 'Argazkia'"></h3>
                <button type="button" @click="$refs.photoDialog.close()">&times;</button>
            </header>
            <div>
                <figure x-show="selectedPhoto && selectedPhoto.argazkia_url">
                    <img :src="selectedPhoto?.argazkia_url" :alt="selectedPhoto?.izena">
                    <figcaption x-text="selectedPhoto?.deskribapena"></figcaption>
                </figure>
                <p x-show="!selectedPhoto || !selectedPhoto.argazkia_url">Argazkirik ez dago.</p>
            </div>
            <footer>
                <button type="button" data-botoia="nagusia" @click="$refs.photoDialog.close()">Itxi</button>
            </footer>
        </article>
    </dialog>

    @if($canManage)
        <dialog data-modala x-ref="xmlDialog">
            <article>
                <header>
                    <h3>XML Inportatu</h3>
                    <button type="button" @click="$refs.xmlDialog.close()">&times;</button>
                </header>
                <div>
                    <form method="POST" action="{{ route('inbentarioa.xml.import') }}" enctype="multipart/form-data" data-inprimakia>
                        @csrf
                        <fieldset data-zutabeak="1">
                            <legend>XML fitxategia hautatu</legend>
                            <label>
                                Fitxategia (*.xml) *
                                <input type="file" name="xml_fitxategia" accept=".xml,text/xml,application/xml" required>
                                <small>Existitzen diren artikuluen egoera eguneratuko da (BILTEGIAN, ITZULITA, IRAUNGITA).</small>
                            </label>
                        </fieldset>
                        <footer>
                            <button type="button" data-botoia="bigarrena" @click="$refs.xmlDialog.close()">Utzi</button>
                            <button type="submit" data-botoia="nagusia">Inportatu</button>
                        </footer>
                    </form>
                </div>
            </article>
        </dialog>
    @endif
</section>
@endsection

@push('scripts')
<script>
function inbentarioPage(initialItems, canManage) {
    return {
        items: initialItems,
        canManage,
        bilaketa: '',
        kategoria: '',
        egoera: '',
        selectedPhoto: null,
        online: navigator.onLine,
        async init() {
            window.addEventListener('online', () => { this.online = true; });
            window.addEventListener('offline', () => { this.online = false; this.loadOfflineSnapshot(); });
            window.addEventListener('galdutakoak:snapshot-updated', () => this.mergeOfflinePending());
            if (!navigator.onLine) {
                await this.loadOfflineSnapshot();
            } else {
                await this.mergeOfflinePending();
            }
        },
        async loadOfflineSnapshot() {
            if (!window.OfflineDB) return;
            const snap = await window.OfflineDB.getSnapshot('artikuluak');
            if (Array.isArray(snap) && snap.length > 0) {
                this.items = snap;
            }
            await this.mergeOfflinePending();
        },
        async mergeOfflinePending() {
            if (!window.OfflineDB) return;
            const queue = await window.OfflineDB.getQueue();
            const pendingCreates = queue
                .filter(q => q.action === 'artikulua.create' && q.status !== 'synced')
                .map((q, idx) => ({
                    id: q.temp_id || ('OFFLINE-' + (idx + 1)),
                    izena: q.payload.a_izena,
                    deskribapena: q.payload.a_deskribapena,
                    kategoria: q.payload.kategoria_izena || '—',
                    kokalekua: q.payload.kokalekua_izena || '—',
                    sarrera_data: q.payload.sarrera_data || new Date().toISOString().slice(0, 10),
                    egoera: 'aurkitua',
                    egoera_testua: 'Biltegian (Offline)',
                    argazkia_url: null
                }));
            const base = this.items.filter(i => !String(i.id).startsWith('OFFLINE-'));
            this.items = [...pendingCreates, ...base];
        },
        get filtered() {
            const q = this.bilaketa.trim().toLowerCase();
            return this.items.filter(item => {
                const matchText = !q ||
                    String(item.id).toLowerCase().includes(q) ||
                    String(item.izena).toLowerCase().includes(q) ||
                    String(item.deskribapena).toLowerCase().includes(q);
                const matchKat = !this.kategoria || item.kategoria === this.kategoria;
                const matchEg = !this.egoera || item.egoera === this.egoera;
                return matchText && matchKat && matchEg;
            });
        },
        garbitu() {
            this.bilaketa = '';
            this.kategoria = '';
            this.egoera = '';
        },
        ikusiIrudia(item) {
            this.selectedPhoto = item;
            this.$refs.photoDialog.showModal();
        }
    };
}
</script>
@endpush
