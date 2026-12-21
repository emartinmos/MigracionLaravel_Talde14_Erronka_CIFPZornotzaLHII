<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kategoria;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KategoriaController extends Controller
{
    public function index(): View
    {
        $kategoriak = Kategoria::withCount('artikuluak')->orderBy('id_kategoria')->get();

        return view('admin.kategoriak', [
            'kategoriak' => $kategoriak,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'izena' => ['required', 'string', 'max:50'],
        ]);

        Kategoria::create([
            'izena' => trim($validated['izena']),
        ]);

        return redirect()
            ->route('admin.kategoriak.index')
            ->with('toast_arrakasta', "Kategoria berria gehitu da: {$validated['izena']}");
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $kategoria = Kategoria::findOrFail($id);
        $validated = $request->validate([
            'izena' => ['required', 'string', 'max:50'],
        ]);

        $kategoria->update(['izena' => trim($validated['izena'])]);

        return redirect()
            ->route('admin.kategoriak.index')
            ->with('toast_arrakasta', "Kategoria eguneratu da: {$kategoria->izena}");
    }

    public function destroy(int $id): RedirectResponse
    {
        $kategoria = Kategoria::findOrFail($id);
        $izena = $kategoria->izena;
        $kategoria->delete();

        return redirect()
            ->route('admin.kategoriak.index')
            ->with('toast_arrakasta', "Kategoria ezabatu da: {$izena}");
    }
}
