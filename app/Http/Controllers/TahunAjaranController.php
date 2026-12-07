<?php

namespace App\Http\Controllers;

use App\Models\TahunAjaran;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TahunAjaranController extends Controller
{
    public function index()
    {
        $ta = TahunAjaran::latest()->paginate(10);
        return view('tahun-ajaran.index', compact('ta'));
    }

    public function create()
    {
        return view('tahun-ajaran.create');
    }

    public function store(Request $request)
    {
        $request->merge(['nama' => trim((string) $request->input('nama'))]);

        $validated = $request->validate([
            'nama' => [
                'required',
                'string',
                Rule::unique('tahun_ajaran', 'nama')->where(fn ($q) => $q->where('semester', $request->input('semester'))),
            ],
            'semester' => 'required|in:ganjil,genap',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after:tanggal_mulai',
            'is_aktif' => 'boolean',
        ], [
            'nama.unique' => 'Tahun ajaran dan semester tersebut sudah terdaftar.',
        ]);

        $validated['is_aktif'] = $request->boolean('is_aktif');

        // Jika diset aktif, nonaktifkan yang lain
        if ($validated['is_aktif']) {
            TahunAjaran::where('is_aktif', true)->update(['is_aktif' => false]);
        }
        TahunAjaran::create($validated);
        return redirect()->route('tahun-ajaran.index')->with('success', 'Tahun ajaran berhasil ditambahkan.');
    }

    public function edit(TahunAjaran $tahunAjaran)
    {
        return view('tahun-ajaran.edit', compact('tahunAjaran'));
    }

    public function update(Request $request, TahunAjaran $tahunAjaran)
    {
        $request->merge(['nama' => trim((string) $request->input('nama'))]);

        $validated = $request->validate([
            'nama' => [
                'required',
                'string',
                Rule::unique('tahun_ajaran', 'nama')
                    ->where(fn ($q) => $q->where('semester', $request->input('semester')))
                    ->ignore($tahunAjaran->id),
            ],
            'semester' => 'required|in:ganjil,genap',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after:tanggal_mulai',
            'is_aktif' => 'boolean',
        ], [
            'nama.unique' => 'Tahun ajaran dan semester tersebut sudah terdaftar.',
        ]);

        $validated['is_aktif'] = $request->boolean('is_aktif');

        if ($validated['is_aktif']) {
            TahunAjaran::where('is_aktif', true)->where('id', '!=', $tahunAjaran->id)->update(['is_aktif' => false]);
        }
        $tahunAjaran->update($validated);
        return redirect()->route('tahun-ajaran.index')->with('success', 'Tahun ajaran berhasil diupdate.');
    }

    public function destroy(TahunAjaran $tahunAjaran)
    {
        $tahunAjaran->delete();
        return redirect()->route('tahun-ajaran.index')->with('success', 'Tahun ajaran berhasil dihapus.');
    }

    public function show(TahunAjaran $tahunAjaran)
    {
        return redirect()->route('tahun-ajaran.index');
    }
}
