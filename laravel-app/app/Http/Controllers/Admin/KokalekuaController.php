<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kokalekua;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KokalekuaController extends Controller
{
    public function index(): View
    {
        $kokalekuak = Kokalekua::withCount('artikuluak')->orderBy('id_kokalekua')->get();

        return view('admin.kokalekuak', [
            'kokalekuak' => $kokalekuak,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'armairua' => ['required', 'string', 'max:50'],
            'apala' => ['nullable', 'string', 'max:50'],
            'bha_da' => ['nullable', 'boolean'],
        ]);

        Kokalekua::create([
            'armairua' => strtoupper(trim($validated['armairua'])),
            'apala' => trim((string) ($validated['apala'] ?? '')) ?: null,
            'bha_da' => $request->boolean('bha_da'),
        ]);

        return redirect()
            ->route('admin.kokalekuak.index')
            ->with('toast_arrakasta', 'Kokaleku berria ondo gehitu da.');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $kokalekua = Kokalekua::findOrFail($id);
        $validated = $request->validate([
            'armairua' => ['required', 'string', 'max:50'],
            'apala' => ['nullable', 'string', 'max:50'],
            'bha_da' => ['nullable', 'boolean'],
        ]);

        $kokalekua->update([
            'armairua' => strtoupper(trim($validated['armairua'])),
            'apala' => trim((string) ($validated['apala'] ?? '')) ?: null,
            'bha_da' => $request->boolean('bha_da'),
        ]);

        return redirect()
            ->route('admin.kokalekuak.index')
            ->with('toast_arrakasta', 'Kokalekua ondo eguneratu da.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $kokalekua = Kokalekua::findOrFail($id);
        $kokalekua->delete();

        return redirect()
            ->route('admin.kokalekuak.index')
            ->with('toast_arrakasta', 'Kokalekua ezabatu da.');
    }
}
