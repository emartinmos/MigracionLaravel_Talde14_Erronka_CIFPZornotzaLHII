@extends('layouts.app')

@section('title', 'Artikulua editatu · '.__('app.app_title'))
@section('header', 'Artikulua editatu — '.$artikulua->id_artikulua)

@section('content')
<section data-orria="editatu">
    <form
        method="POST"
        action="{{ route('inbentarioa.update', $artikulua->id_artikulua) }}"
        enctype="multipart/form-data"
        data-inprimakia
        data-offline-action="artikulua.update"
        data-offline-entity-id="{{ $artikulua->id_artikulua }}"
        @submit="handleOfflineForm($event, 'artikulua.update', '{{ $artikulua->id_artikulua }}')"
    >
        @csrf
        @method('PUT')

        <fieldset>
            <legend>Artikuluaren datuak ({{ $artikulua->id_artikulua }})</legend>

            <label>
                Izena *
                <input type="text" name="a_izena" value="{{ old('a_izena', $artikulua->a_izena) }}" required maxlength="200">
            </label>

            <label>
                Kategoria
                <select name="id_kategoria">
                    <option value="">— Hautatu —</option>
                    @foreach($kategoriak as $kat)
                        <option value="{{ $kat->id_kategoria }}" @selected(old('id_kategoria', $artikulua->id_kategoria) == $kat->id_kategoria)>
                            {{ $kat->izena }}
                        </option>
                    @endforeach
                </select>
            </label>

            <label>
                Kokalekua
                <select name="id_kokalekua">
                    <option value="">— Hautatu kokalekua —</option>
                    @foreach($kokalekuak as $kok)
                        <option value="{{ $kok->id_kokalekua }}" @selected(old('id_kokalekua', $artikulua->id_kokalekua) == $kok->id_kokalekua)>
                            {{ $kok->kokaleku_osoa }}@if($kok->bha_da) (BHA)@endif
                        </option>
                    @endforeach
                </select>
            </label>

            <label>
                Argazkia aldatu (aukerazkoa)
                <input type="file" name="argazkia" accept=".jpg,.jpeg,.png,.gif,.webp">
                <small>
                    @if($artikulua->argazkia)
                        Uneko argazkia: {{ $artikulua->argazkia }}
                    @else
                        Ez da irudirik hautatu.
                    @endif
                </small>
            </label>

            <label data-zabalera="osoa">
                Deskribapena *
                <textarea name="a_deskribapena" required>{{ old('a_deskribapena', $artikulua->a_deskribapena) }}</textarea>
            </label>
        </fieldset>

        <footer>
            <a href="{{ route('inbentarioa.index') }}" data-botoia="bigarrena">{{ __('app.common.cancel') }}</a>
            <button type="submit" data-botoia="nagusia">{{ __('app.common.save') }}</button>
        </footer>
    </form>
</section>
@endsection
