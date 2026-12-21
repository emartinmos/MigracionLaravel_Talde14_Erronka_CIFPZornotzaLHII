<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Langilea;
use App\Models\Rola;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class LangileaController extends Controller
{
    public function index(): View
    {
        $langileak = Langilea::with('rola')->orderBy('id_langile')->get();
        $rolak = Rola::orderBy('id_rola')->get();

        $langileJson = $langileak->map(static fn (Langilea $l): array => [
            'id' => $l->id_langile,
            'izena' => $l->izena,
            'abizena' => $l->abizena,
            'izen_osoa' => $l->izenOsoa(),
            'erabiltzailea' => $l->erabiltzailea,
            'id_rola' => $l->id_rola,
            'rola' => $l->rolaIzena(),
            'update_url' => route('admin.langileak.update', $l->id_langile),
            'delete_url' => route('admin.langileak.destroy', $l->id_langile),
        ])->values();

        return view('admin.langileak', [
            'langileJson' => $langileJson,
            'rolak' => $rolak,
            'currentUserId' => auth()->id(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'izena' => ['required', 'string', 'max:50'],
            'abizena' => ['required', 'string', 'max:50'],
            'erabiltzailea' => ['required', 'string', 'max:50', 'unique:LANGILEA,erabiltzailea'],
            'id_rola' => ['required', 'integer', 'exists:ROLA,id_rola'],
            'pasahitza' => ['required', 'string', Password::min(10)->letters()->numbers(), 'confirmed'],
        ]);

        $created = Langilea::create([
            'izena' => trim($validated['izena']),
            'abizena' => trim($validated['abizena']),
            'erabiltzailea' => trim($validated['erabiltzailea']),
            'pasahitza_hash' => Hash::make($validated['pasahitza']),
            'id_rola' => (int) $validated['id_rola'],
        ]);

        Log::channel('security')->info('employee_created', [
            'actor_id' => $request->user()?->id_langile,
            'target_id' => $created->id_langile,
            'username' => $created->erabiltzailea,
            'role_id' => $created->id_rola,
            'ip' => $request->ip(),
        ]);

        return redirect()
            ->route('admin.langileak.index')
            ->with('toast_arrakasta', "Langilea ondo gehitu da: {$validated['erabiltzailea']}");
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $langilea = Langilea::findOrFail($id);

        $validated = $request->validate([
            'izena' => ['required', 'string', 'max:50'],
            'abizena' => ['required', 'string', 'max:50'],
            'erabiltzailea' => [
                'required',
                'string',
                'max:50',
                Rule::unique('LANGILEA', 'erabiltzailea')->ignore($langilea->id_langile, 'id_langile'),
            ],
            'id_rola' => ['required', 'integer', 'exists:ROLA,id_rola'],
            'pasahitza' => ['nullable', 'string', Password::min(10)->letters()->numbers()],
        ]);

        $payload = [
            'izena' => trim($validated['izena']),
            'abizena' => trim($validated['abizena']),
            'erabiltzailea' => trim($validated['erabiltzailea']),
            'id_rola' => (int) $validated['id_rola'],
        ];

        $passwordChanged = false;
        if (! empty($validated['pasahitza'])) {
            $payload['pasahitza_hash'] = Hash::make($validated['pasahitza']);
            $passwordChanged = true;
        }

        $langilea->update($payload);

        Log::channel('security')->info('employee_updated', [
            'actor_id' => $request->user()?->id_langile,
            'target_id' => $langilea->id_langile,
            'username' => $langilea->erabiltzailea,
            'role_id' => $langilea->id_rola,
            'password_changed' => $passwordChanged,
            'ip' => $request->ip(),
        ]);

        return redirect()
            ->route('admin.langileak.index')
            ->with('toast_arrakasta', "Langilea eguneratu da: {$langilea->erabiltzailea}");
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        if ((int) $request->user()?->id_langile === $id) {
            return redirect()
                ->route('admin.langileak.index')
                ->with('toast_errorea', 'Ezin duzu zeure burua ezabatu.');
        }

        $langilea = Langilea::findOrFail($id);
        $izena = $langilea->erabiltzailea;
        $langilea->delete();

        Log::channel('security')->warning('employee_deleted', [
            'actor_id' => $request->user()?->id_langile,
            'target_id' => $id,
            'username' => $izena,
            'ip' => $request->ip(),
        ]);

        return redirect()
            ->route('admin.langileak.index')
            ->with('toast_arrakasta', "Langilea ezabatu da: {$izena}");
    }
}
