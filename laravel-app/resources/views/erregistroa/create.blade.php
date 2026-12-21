@extends('layouts.app')

@section('title', 'Erregistroa · '.__('app.app_title'))
@section('header', __('app.nav.erregistroa'))

@section('content')
<section data-orria="erregistroa">
    @if(session('erreklamazio_bateragarriak'))
        <section role="alert" data-mota="abisua">
            <strong>Antzeko erreklamazio irekiak aurkitu dira!</strong>
            <ul>
                @foreach(session('erreklamazio_bateragarriak') as $bat)
                    <li>
                        <strong>E-{{ $bat['id'] }}</strong> — {{ $bat['jabea'] }} ({{ $bat['telefonoa'] }}):
                        {{ $bat['deskribapena'] }}
                        @if(auth()->user()?->canManageOperations())
                            &mdash; <a href="{{ $bat['emanaldia_url'] }}"><u>Emanaldia formalizatu</u></a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <form
        method="POST"
        action="{{ route('erregistroa.store') }}"
        enctype="multipart/form-data"
        data-inprimakia
        @submit="handleOfflineForm($event, 'artikulua.create')"
    >
        @csrf

        <fieldset>
            <legend>Artikuluaren datuak</legend>

            <label>
                Izena *
                <input type="text" name="a_izena" value="{{ old('a_izena') }}" placeholder="Adib.: Eskola-motxila" required maxlength="200">
            </label>

            <label>
                Kategoria *
                <select name="id_kategoria" required>
                    <option value="">— Hautatu —</option>
                    @foreach($kategoriak as $kat)
                        <option value="{{ $kat->id_kategoria }}" @selected(old('id_kategoria') == $kat->id_kategoria)>
                            {{ $kat->izena }}
                        </option>
                    @endforeach
                </select>
            </label>

            <label data-zabalera="osoa">
                Deskribapena *
                <textarea name="a_deskribapena" placeholder="Ezaugarri bereizgarriak, etiketak, edukia..." required>{{ old('a_deskribapena') }}</textarea>
            </label>

            <label>
                Sarrera-data
                <input type="date" name="sarrera_data" value="{{ old('sarrera_data', now()->format('Y-m-d')) }}">
            </label>

            <label>
                Biltegiko kokalekua
                <select name="id_kokalekua">
                    <option value="">— Hautatu kokalekua —</option>
                    @foreach($kokalekuak as $kok)
                        <option value="{{ $kok->id_kokalekua }}" @selected(old('id_kokalekua') == $kok->id_kokalekua)>
                            {{ $kok->kokaleku_osoa }}@if($kok->bha_da) (BHA)@endif
                        </option>
                    @endforeach
                </select>
            </label>

            <label>
                Aurkipen-lekua
                <input type="text" name="aurkipen_lekua" value="{{ old('aurkipen_lekua') }}" placeholder="Adib.: Portua" maxlength="200">
            </label>

            <label>
                Argazkia (JPG, PNG, WEBP · max 5 MB)
                <input type="file" name="argazkia" accept=".jpg,.jpeg,.png,.gif,.webp">
            </label>

            <label data-lerroa="horizontal" data-zabalera="osoa">
                <input type="checkbox" name="iragankorra" value="1" @checked(old('iragankorra'))>
                Iragankorra (galkorra / bolumen berezia)
            </label>
        </fieldset>

        <fieldset>
            <legend>Aurkitu duen pertsonaren datuak</legend>
            <p data-zabalera="osoa">Objektua aurkitu eta udaletxera ekarri duen pertsona (2 urte igarota jakinaraziko zaio).</p>

            <label>
                Izena *
                <input type="text" name="aurk_izena" value="{{ old('aurk_izena') }}" placeholder="Iker" required maxlength="100">
            </label>

            <label>
                Abizena *
                <input type="text" name="aurk_abizena" value="{{ old('aurk_abizena') }}" placeholder="Mendia" required maxlength="100">
            </label>

            <label>
                Telefonoa
                <input type="tel" name="aurk_telefonoa" value="{{ old('aurk_telefonoa') }}" placeholder="666 12 34 56" maxlength="20">
            </label>

            <label>
                E-posta
                <input type="email" name="aurk_emaila" value="{{ old('aurk_emaila') }}" placeholder="i.mendia@mail.eus" maxlength="100">
            </label>
        </fieldset>

        <footer>
            <a href="{{ route('inbentarioa.index') }}" data-botoia="bigarrena">{{ __('app.common.cancel') }}</a>
            <button type="submit" data-botoia="nagusia">Erregistratu</button>
        </footer>
    </form>
</section>
@endsection
