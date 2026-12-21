@extends('layouts.admin')

@section('title', 'Auditoria · Administrazioa')
@section('header', 'Auditoria')

@section('content')
<section
    data-orria="inbentarioa"
    x-data="auditoriaPage({{ Js::from($mugimenduJson) }})"
>
    <section data-txartela>
        <header>
            <div>
                <h2>Mugimenduen auditoria</h2>
                <p x-text="filtered.length + ' mugimendu'"></p>
            </div>
            <menu>
                <a href="{{ route('admin.auditoria.index') }}" data-botoia="bigarrena">{{ __('app.common.refresh') }}</a>
                <a href="{{ route('admin.auditoria.csv') }}" data-botoia="nagusia">&darr; CSV esportatu</a>
            </menu>
        </header>

        <form data-iragazkia @submit.prevent>
            <input type="search" x-model="bilaketa" placeholder="Bilatu langile, ekintza edo ID..." aria-label="Bilatu">
            <label>
                Nondik:
                <input type="date" x-model="hasiera">
            </label>
            <label>
                Nora:
                <input type="date" x-model="amaiera">
            </label>
            <button type="button" data-botoia="bigarrena" @click="bilaketa=''; hasiera=''; amaiera='';">Garbitu</button>
        </form>

        <div data-taula>
            <table>
                <thead>
                    <tr>
                        <th>Data</th>
                        <th>Langilea</th>
                        <th>Ekintza</th>
                        <th>Xehetasunak (ID)</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="m in filtered" :key="m.id">
                        <tr>
                            <td x-text="m.data"></td>
                            <td><strong x-text="m.langilea"></strong></td>
                            <td x-text="m.ekintza"></td>
                            <td x-text="m.artikulua"></td>
                        </tr>
                    </template>
                    <tr x-show="filtered.length === 0">
                        <td colspan="4">{{ __('app.common.no_records') }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</section>
@endsection

@push('scripts')
<script>
function auditoriaPage(items) {
    return {
        items,
        bilaketa: '',
        hasiera: '',
        amaiera: '',
        get filtered() {
            const q = this.bilaketa.trim().toLowerCase();
            return this.items.filter(m => {
                const matchText = !q ||
                    m.langilea.toLowerCase().includes(q) ||
                    m.ekintza.toLowerCase().includes(q) ||
                    m.artikulua.toLowerCase().includes(q);
                const matchStart = !this.hasiera || (m.data_eguna && m.data_eguna >= this.hasiera);
                const matchEnd = !this.amaiera || (m.data_eguna && m.data_eguna <= this.amaiera);
                return matchText && matchStart && matchEnd;
            });
        }
    };
}
</script>
@endpush
