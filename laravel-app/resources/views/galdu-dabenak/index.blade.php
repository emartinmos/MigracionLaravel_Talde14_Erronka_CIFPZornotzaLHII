@extends('layouts.app')

@section('title', 'Galdu dabenak · '.__('app.app_title'))
@section('header', 'Galdu duten pertsonak')

@push('styles')
    <link rel="stylesheet" href="/css/pages/inbentarioa.css">
@endpush

@section('content')
<section
    data-orria="inbentarioa"
    x-data="galduDabenakPage({{ Js::from($zerrendaJson) }})"
    x-init="init()"
>
    <section data-txartela>
        <header>
            <div>
                <h2>Galdu duten pertsonen erreklamazioak</h2>
                <p x-text="filtered.length + ' erregistro'"></p>
            </div>
            <menu>
                <a href="{{ route('galdu-dabenak.index') }}" data-botoia="bigarrena">{{ __('app.common.refresh') }}</a>
            </menu>
        </header>

        <form data-iragazkia @submit.prevent>
            <label>
                <input type="checkbox" x-model="egindak">
                Egindak erakutsi
            </label>

            <label>
                <input type="checkbox" x-model="baztertuak" @change="if(!baztertuak){ hasiera=''; amaiera=''; }">
                Baztertuak erakutsi
            </label>

            <template x-if="baztertuak">
                <label>
                    Nondik:
                    <input type="date" x-model="hasiera">
                </label>
            </template>

            <template x-if="baztertuak">
                <label>
                    Nora:
                    <input type="date" x-model="amaiera">
                </label>
            </template>
        </form>

        <div data-taula>
            <table>
                <thead>
                    <tr>
                        <th>Zbk</th>
                        <th>Data</th>
                        <th>Izena</th>
                        <th>Abizena</th>
                        <th>Telefonoa</th>
                        <th>E-maila</th>
                        <th>Kategoria</th>
                        <th>Deskribapena</th>
                        <th>Egoera</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="item in filtered" :key="item.id">
                        <tr>
                            <td><strong x-text="'E-' + item.id"></strong></td>
                            <td x-text="item.data || '—'"></td>
                            <td x-text="item.izena"></td>
                            <td x-text="item.abizena"></td>
                            <td x-text="item.telefonoa"></td>
                            <td x-text="item.emaila"></td>
                            <td x-text="item.kategoria"></td>
                            <td x-text="item.deskribapena"></td>
                            <td>
                                <span :data-egoera="item.egoera" x-text="item.egoera_testua"></span>
                            </td>
                        </tr>
                    </template>
                    <tr x-show="filtered.length === 0">
                        <td colspan="9">{{ __('app.common.no_records') }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</section>
@endsection

@push('scripts')
<script>
function galduDabenakPage(initialItems) {
    return {
        items: initialItems,
        egindak: false,
        baztertuak: false,
        hasiera: '',
        amaiera: '',
        async init() {
            if (!navigator.onLine && window.OfflineDB) {
                const snap = await window.OfflineDB.getSnapshot('erreklamazioak');
                if (Array.isArray(snap) && snap.length > 0) {
                    this.items = snap.map(e => ({
                        id: e.id,
                        data: e.data,
                        izena: e.jabea_izena || '—',
                        abizena: e.jabea_abizena || '—',
                        telefonoa: e.telefonoa,
                        emaila: e.emaila,
                        kategoria: e.kategoria,
                        deskribapena: e.deskribapena,
                        egoera: e.egoera,
                        egoera_testua: e.egoera_testua
                    }));
                }
            }
        },
        get filtered() {
            return this.items.filter(e => {
                if (e.egoera === 'ebatzita' && !this.egindak) return false;
                if (e.egoera === 'baztertuta') {
                    if (!this.baztertuak) return false;
                    if (e.data) {
                        if (this.hasiera && e.data < this.hasiera) return false;
                        if (this.amaiera && e.data > this.amaiera) return false;
                    }
                }
                return true;
            });
        }
    };
}
</script>
@endpush
