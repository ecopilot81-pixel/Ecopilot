<?php

namespace App\Http\Controllers;

use App\Models\Perfile;
use App\Models\PuntoRecolecione;
use Cloudinary\Cloudinary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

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

    // CONSULTAR EL PERFIL DEL USUARIO AUTENTICADO
    public function miPerfil(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'user' => $user->only([
                'id',
                'name',
                'email',
                'rol_id',
                'puntos_totales',
                'estado_usuario',
            ]),
            'profile' => $user->perfil,
            'stats' => [
                'recyclingRecords' => $user->registrosReciclaje()->count(),
                'claimedRewards' => $user->recompensasReclamadas()->count(),
            ],
        ], 200);
    }

    // CREAR O ACTUALIZAR EL PERFIL DEL USUARIO AUTENTICADO
    public function actualizarMiPerfil(Request $request)
    {
        $user = $request->user();
        $perfil = $user->perfil;

        // Al editar, permite conservar el alias que ya pertenece a este perfil.
        $reglaAlias = 'unique:perfiles,alias';
        if ($perfil) {
            $reglaAlias .= ',' . $perfil->id;
        }

        $validated = $request->validate([
            'nombre'       => 'required|string|max:50',
            'apellido'     => 'required|string|max:50',
            'alias'        => 'required|string|max:50|' . $reglaAlias,
            'telefono'     => 'nullable|string|max:20',
            'ciudad'       => 'nullable|string|max:100',
            'foto_perfil'  => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'biografia'    => 'nullable|string',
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

        // El perfil siempre queda asociado al usuario autenticado, no a un ID enviado por la app.
        $validated['user_id'] = $user->id;
        $user->perfil()->updateOrCreate([], $validated);

        $user = $user->fresh();

        return response()->json([
            'user' => $user->only([
                'id',
                'name',
                'email',
                'rol_id',
                'puntos_totales',
                'estado_usuario',
            ]),
            'profile' => $user->perfil,
            'stats' => [
                'recyclingRecords' => $user->registrosReciclaje()->count(),
                'claimedRewards' => $user->recompensasReclamadas()->count(),
            ],
        ], 200);
    }

    // ELIMINAR LA CUENTA DEL USUARIO AUTENTICADO
    public function eliminarMiCuenta(Request $request)
    {
        $validated = $request->validate([
            'password' => 'required|string',
        ]);
        $user = $request->user();

        if (!Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'La contraseña no es correcta.',
            ], 422);
        }

        // La base de datos impide borrar usuarios que aún administran puntos.
        if (PuntoRecolecione::where('administrador_id', $user->id)->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar la cuenta mientras administre puntos de recolección.',
            ], 409);
        }

        $user->delete();

        return response()->json([
            'message' => 'Cuenta eliminada correctamente.',
        ], 200);
    }
}
