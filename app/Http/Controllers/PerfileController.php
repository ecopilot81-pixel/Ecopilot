<?php

namespace App\Http\Controllers;

use App\Models\Perfile;
use Cloudinary\Cloudinary;
use Illuminate\Http\Request;

class PerfileController extends Controller
{
    // METODO MOSTAR TODO LOS DATOS
    public function index() {

        $perfiles = Perfile::all();
        return response()->json($perfiles, 200);
    }
    // CREAR UN REGISTRO 
    public function store(Request $request) {

        $validated = $request->validate([
            'nombre'       =>    'required|string|max:50',
            'apellido'     =>    'required|string|max:50',
            'alias'        =>    'nullable|string|max:50|unique:perfiles,alias',
            'telefono'     =>    'nullable|string|max:20',
            'ciudad'       =>    'nullable|string|max:100',
            'foto_perfil' =>     'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'biografia'   =>     'nullable|string',
            'user_id'     =>     'required|exists:users,id|unique:perfiles,user_id',
        ]);

        if ($request->hasFile('foto_perfil')) {
            $cloudinary = new Cloudinary([
                'cloud' => [
                    'cloud_name' => config('services.cloudinary.cloud_name'),
                    'api_key' => config('services.cloudinary.api_key'),
                    'api_secret' => config('services.cloudinary.api_secret'),
                ],
                'url' => ['secure' => true],
            ]);

            $resultado = $cloudinary->uploadApi()->upload(
                $request->file('foto_perfil')->getRealPath(),
                [
                    'folder' => 'perfiles',
                    'resource_type' => 'image',
                ]
            );
            $validated['foto_perfil'] = $resultado['secure_url'];
        }

        $perfil = Perfile::create($validated);
        return response()->json($perfil, 201);
    }
    // MOSTRAR UN SOLO REGISTRO
    public function show($id) {

        $perfil = Perfile::findOrFail($id);
        return response()->json($perfil, 200);
    }
    // ACTUALIZAR REGISTRO
public function update(Request $request, $id) 
{
    $perfil = Perfile::findOrFail($id);

    $validated = $request->validate([
            'nombre'      => 'required|string|max:50',
            'apellido'    => 'required|string|max:50',
            'alias'       => 'nullable|string|max:50|unique:perfiles,alias,' . $id,
            'telefono'    => 'nullable|string|max:20',
            'ciudad'      => 'nullable|string|max:100',
            'foto_perfil' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'biografia'   => 'nullable|string',
            'user_id'     => 'required|exists:users,id|unique:perfiles,user_id,' . $id 
    ]);

    if ($request->hasFile('foto_perfil')) {
        $cloudinary = new Cloudinary([
            'cloud' => [
                'cloud_name' => config('services.cloudinary.cloud_name'),
                'api_key' => config('services.cloudinary.api_key'),
                'api_secret' => config('services.cloudinary.api_secret'),
            ],
            'url' => ['secure' => true],
        ]);

        $resultado = $cloudinary->uploadApi()->upload(
            $request->file('foto_perfil')->getRealPath(),
            [
                'folder' => 'perfiles',
                'resource_type' => 'image',
            ]
        );
        $validated['foto_perfil'] = $resultado['secure_url'];
    }

    $perfil->update($validated);

    return response()->json($perfil, 200);
}
    // ELIMINIAR UN REGISTRO 
    public function destroy($id) {

        $perfil = Perfile::findOrFail($id);
        $perfil->delete();
        return response()->json(['message' => 'Eliminado correctamente'], 200);
    }
}
