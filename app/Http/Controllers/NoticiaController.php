<?php

namespace App\Http\Controllers;

use App\Models\Noticia;
use Cloudinary\Cloudinary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class NoticiaController extends Controller
{
    // METODO MOSTAR TODO LOS DATOS
    public function index()
    {

        $noticias = Noticia::all();

        return response()->json($noticias, 200);
    }

    // CREAR UN REGISTRO
    public function store(Request $request)
    {
        $validated = $request->validate([
            'titulo' => 'required|string|max:255',
            'resumen' => 'required|string',
            'contenido' => 'required|string',
            'imagen_destacada' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'fuente' => 'nullable|string|max:255',
            'url_fuente' => 'nullable|string|url|max:255',
            'estado_noticia' => 'nullable|string|max:50',
            'categoria_global_id' => 'required|exists:categoria_globals,id',
        ]);

        if ($request->hasFile('imagen_destacada')) {
            $cloudinary = new Cloudinary([
                'cloud' => [
                    'cloud_name' => config('services.cloudinary.cloud_name'),
                    'api_key' => config('services.cloudinary.api_key'),
                    'api_secret' => config('services.cloudinary.api_secret'),
                ],
                'url' => ['secure' => true],
            ]);

            $resultado = $cloudinary->uploadApi()->upload(
                $request->file('imagen_destacada')->getRealPath(),
                [
                    'folder' => 'noticias',
                    'resource_type' => 'image',
                ]
            );
            $validated['imagen_destacada'] = $resultado['secure_url'];
        }

        $validated['user_id'] = $request->user()->id;
        $noticia = Noticia::create($validated);

        return response()->json($noticia, 201);
    }

    // MOSTRAR UN SOLO REGISTRO
    public function show($id)
    {

        $noticia = Noticia::findOrFail($id);

        return response()->json($noticia, 200);
    }

    // Restringe las modificaciones móviles al rol administrador y reutiliza el CRUD existente.
    public function updateFromMobile(Request $request, $id)
    {
        $this->authorizeMobileAdministrator($request);

        return $this->update($request, $id);
    }

    public function destroyFromMobile(Request $request, $id)
    {
        $this->authorizeMobileAdministrator($request);

        return $this->destroy($id);
    }

    private function authorizeMobileAdministrator(Request $request): void
    {
        abort_unless(
            $request->user()?->role?->nombre === 'Administrador',
            403,
            'Solo un administrador puede gestionar noticias.'
        );
    }

    // ACTUALIZAR REGISTRO
    public function update(Request $request, $id)
    {
        $noticia = Noticia::findOrFail($id);
        $validated = $request->validate([
            'titulo' => 'required|string|max:255',
            'resumen' => 'required|string',
            'contenido' => 'required|string',
            'imagen_destacada' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'fuente' => 'nullable|string|max:255',
            'url_fuente' => 'nullable|string|url|max:255',
            'estado_noticia' => 'nullable|string|max:50',
            'categoria_global_id' => 'required|exists:categoria_globals,id',
        ]);

        $imagenAnterior = $noticia->imagen_destacada;
        if ($request->hasFile('imagen_destacada')) {
            $cloudinary = new Cloudinary([
                'cloud' => [
                    'cloud_name' => config('services.cloudinary.cloud_name'),
                    'api_key' => config('services.cloudinary.api_key'),
                    'api_secret' => config('services.cloudinary.api_secret'),
                ],
                'url' => ['secure' => true],
            ]);

            $resultado = $cloudinary->uploadApi()->upload(
                $request->file('imagen_destacada')->getRealPath(),
                [
                    'folder' => 'noticias',
                    'resource_type' => 'image',
                ]
            );
            $validated['imagen_destacada'] = $resultado['secure_url'];
        }

        $noticia->update($validated);

        // Conserva compatibilidad con imágenes locales anteriores; las URLs de Cloudinary no son rutas locales.
        if ($request->hasFile('imagen_destacada') && str_starts_with($imagenAnterior ?? '', 'noticias/')) {
            Storage::disk('public')->delete($imagenAnterior);
        }

        return response()->json($noticia, 200);
    }

    // ELIMINIAR UN REGISTRO
    public function destroy($id)
    {

        $noticia = Noticia::findOrFail($id);
        $imagen = $noticia->imagen_destacada;
        $noticia->delete();

        if (str_starts_with($imagen ?? '', 'noticias/')) {
            Storage::disk('public')->delete($imagen);
        }

        return response()->json(['message' => 'Eliminado correctamente'], 200);
    }
}
