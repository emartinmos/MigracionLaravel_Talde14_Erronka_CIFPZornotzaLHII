@extends('layouts.app')

@section('title', 'Emanaldia · '.__('app.app_title'))
@section('header', __('app.nav.emanaldia'))

@push('styles')
    <link rel="stylesheet" href="/css/pages/emanaldia.css">
@endpush

@section('content')
<section
    data-orria="emanaldia"
    x-data="emanaldiaPage({{ Js::from($artikuluMap) }}, '{{ old('id_artikulua', $prefill['id_artikulua']) }}', '{{ old('hartzaile_mota', $prefill['hartzaile_mota']) }}')"
>
    <form
        method="POST"
        action="{{ route('emanaldia.store') }}"
        enctype="multipart/form-data"
        data-inprimakia
        @submit="handleOfflineForm($event, 'emanaldia.create')"
    >
        @csrf

        @if($prefill['erreklamazio_id'])
            <input type="hidden" name="erreklamazio_id" value="{{ $prefill['erreklamazio_id'] }}">
        @endif
        @if($prefill['iraungitakoa'])
            <input type="hidden" name="iraungitakoa" value="1">
            <input type="hidden" name="id_artikulua" value="{{ $prefill['id_artikulua'] }}">
        @endif

        <fieldset>
            <legend>Artikulua</legend>

            <label data-zabalera="osoa">
                Artikulua hautatu *
                <select
                    name="id_artikulua"
                    x-model="selectedId"
                    @if($prefill['iraungitakoa']) disabled @else required @endif
                >
                    <option value="">— Hautatu biltegiko artikulu bat —</option>
                    @foreach($artikuluak as $art)
                        <option value="{{ $art->id_artikulua }}">
                            {{ $art->id_artikulua }} – {{ $art->a_izena }}
                        </option>
                    @endforeach
                </select>
            </label>

            <dl data-aurrebista x-cloak x-show="selectedArt">
                <div>
                    <dt>Kodea</dt>
                    <dd x-text="selectedArt?.id"></dd>
                </div>
                <div>
                    <dt>Izena</dt>
                    <dd x-text="selectedArt?.izena"></dd>
                </div>
                <div>
                    <dt>Kokalekua</dt>
                    <dd x-text="selectedArt?.kokalekua"></dd>
                </div>
                <div>
                    <dt>Sarrera · Egoera</dt>
                    <dd x-text="selectedArt ? (selectedArt.sarrera_data + ' · ' + selectedArt.egoera) : ''"></dd>
                </div>
            </dl>
        </fieldset>

        <fieldset>
            <legend>Hartzailearen datuak</legend>

            <div data-aukerak="mota">
                <strong>Mota:</strong>
                <label>
                    <input type="radio" name="hartzaile_mota" value="pertsona" x-model="mota">
                    Pertsona (NAN)
                </label>
                <label>
                    <input type="radio" name="hartzaile_mota" value="erakundea" x-model="mota">
                    Erakundea (IFZ)
                </label>
            </div>

            <template x-if="mota === 'pertsona'">
                <label>
                    NAN / Dokumentua *
                    <input type="text" name="nan" value="{{ old('nan', $prefill['nan']) }}" placeholder="12345678X" required maxlength="15">
                </label>
            </template>

            <template x-if="mota === 'pertsona'">
                <label>
                    Izena *
                    <input type="text" name="izena" value="{{ old('izena', $prefill['izena']) }}" placeholder="Iker" required maxlength="100">
                </label>
            </template>

            <template x-if="mota === 'pertsona'">
                <label>
                    Abizena *
                    <input type="text" name="abizena" value="{{ old('abizena', $prefill['abizena']) }}" placeholder="Mendia" required maxlength="100">
                </label>
            </template>

            <template x-if="mota === 'erakundea'">
                <label>
                    IFZ (Identifikazio Fiskaleko Zenbakia) *
                    <input type="text" name="ift" value="{{ old('ift', $prefill['ift']) }}" placeholder="B48123456" required maxlength="20">
                </label>
            </template>

            <template x-if="mota === 'erakundea'">
                <label>
                    Enpresa / Erakunde izen ofiziala *
                    <input type="text" name="izen_ofiziala" value="{{ old('izen_ofiziala', $prefill['izen_ofiziala']) }}" placeholder="Bermeo SL" required maxlength="150">
                </label>
            </template>

            <label>
                Telefonoa
                <input type="tel" name="telefonoa" value="{{ old('telefonoa', $prefill['telefonoa']) }}" placeholder="666 12 34 56" maxlength="20">
            </label>

            <label>
                E-posta
                <input type="email" name="emaila" value="{{ old('emaila', $prefill['emaila']) }}" placeholder="i.mendia@mail.eus" maxlength="100">
            </label>

            <label data-zabalera="osoa">
                Helbidea
                <input type="text" name="helbidea" value="{{ old('helbidea', $prefill['helbidea']) }}" placeholder="Lamera kalea 12, 1.A" maxlength="200">
            </label>
        </fieldset>

        <fieldset>
            <legend>Oharrak eta berrespena</legend>

            <label data-zabalera="osoa">
                Sinadura dokumentua (PDF, JPG, PNG) *
                <input type="file" name="sinadura" accept=".pdf,.jpg,.jpeg,.png" required>
                <small>Sinadurazko agiria derrigorrezkoa da emanaldia formalizatzeko (max 10 MB).</small>
            </label>

            <label data-zabalera="osoa">
                Oharrak (aukerazkoa)
                <textarea name="oharrak" placeholder="Ohar gehigarriak (aukerazkoa)...">{{ old('oharrak') }}</textarea>
            </label>

            <label data-lerroa="horizontal" data-zabalera="osoa">
                <input type="checkbox" required>
                Hartzaileak bere nortasuna egiaztatu du eta sinadurazko agiria jaso da
            </label>
        </fieldset>

        <footer>
            <a href="{{ $prefill['atzera_url'] }}" data-botoia="bigarrena">{{ __('app.common.cancel') }}</a>
            <button type="submit" data-botoia="nagusia">Emanaldia formalizatu</button>
        </footer>
    </form>
</section>
@endsection

@push('scripts')
<script>
function emanaldiaPage(artikuluMap, initialId, initialMota) {
    return {
        artikuluMap,
        selectedId: initialId || '',
        mota: initialMota === 'erakundea' ? 'erakundea' : 'pertsona',
        get selectedArt() {
            return this.selectedId && this.artikuluMap[this.selectedId]
                ? this.artikuluMap[this.selectedId]
                : null;
        }
    };
}
</script>
@endpush
