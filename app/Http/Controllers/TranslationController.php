<?php

namespace App\Http\Controllers;

use App\Models\Translation;
use App\Models\TranslationValue;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TranslationController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/translations",
     *     tags={"Translations"},
     *     summary="List and search translations",
     *     description="Retrieve paginated translations with optional search filters.",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(name="key", in="query", description="Search by translation key", @OA\Schema(type="string")),
     *     @OA\Parameter(name="value", in="query", description="Search by translation value", @OA\Schema(type="string")),
     *     @OA\Parameter(name="tag", in="query", description="Filter by tag", @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="Successful operation"),
     *     @OA\Response(response=401, description="Unauthorized")
     * )
     */
    // List & search translations
    public function index(Request $request)
    {
        $query = Translation::with(['values', 'tags']);

        // Search by key
        if ($request->has('key')) {
            $query->where('key', 'like', '%' . $request->key . '%');
        }

        // Search by value content
        if ($request->has('value')) {
            $query->whereHas('values', function ($q) use ($request) {
                $q->where('value', 'like', '%' . $request->value . '%');
            });
        }

        // Search by tag
        if ($request->has('tag')) {
            $query->whereHas('tags', function ($q) use ($request) {
                $q->where('name', $request->tag);
            });
        }

        return response()->json($query->paginate(20));
    }

     /**
     * @OA\Post(
     *     path="/api/translations",
     *     tags={"Translations"},
     *     summary="Create a new translation",
     *     security={{"sanctum":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"key","locales"},
     *             @OA\Property(property="key", type="string", example="greeting"),
     *             @OA\Property(property="description", type="string", example="A friendly greeting"),
     *             @OA\Property(
     *                 property="locales",
     *                 type="object",
     *                 example={"en": "Hello", "fr": "Bonjour"}
     *             ),
     *             @OA\Property(
     *                 property="tags",
     *                 type="array",
     *                 @OA\Items(type="string", example="welcome")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=201, description="Translation created"),
     *     @OA\Response(response=400, description="Validation error"),
     *     @OA\Response(response=401, description="Unauthorized")
     * )
     */
    // Create translation
    public function store(Request $request)
    {
        $validated = $request->validate([
            'key' => 'required|string|unique:translations,key',
            'description' => 'nullable|string',
            'locales' => 'required|array', // ['en'=>'Hello', 'fr'=>'Bonjour']
            'tags' => 'array'
        ]);

        DB::transaction(function () use ($validated) {
            $translation = Translation::create([
                'key' => $validated['key'],
                'description' => $validated['description'] ?? null
            ]);

            // Save locales
            foreach ($validated['locales'] as $locale => $value) {
                TranslationValue::create([
                    'translation_id' => $translation->id,
                    'locale' => $locale,
                    'value' => $value
                ]);
            }

            // Save tags
            if (!empty($validated['tags'])) {
                $tagIds = [];
                foreach ($validated['tags'] as $tagName) {
                    $tagIds[] = Tag::firstOrCreate(['name' => $tagName])->id;
                }
                $translation->tags()->sync($tagIds);
            }
        });

        return response()->json(['message' => 'Translation created'], 201);
    }

    /**
     * @OA\Put(
     *     path="/api/translations/{id}",
     *     tags={"Translations"},
     *     summary="Update a translation",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Translation ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             @OA\Property(property="key", type="string", example="greeting_updated"),
     *             @OA\Property(property="description", type="string", example="Updated greeting"),
     *             @OA\Property(
     *                 property="locales",
     *                 type="object",
     *                 example={"en": "Hi", "fr": "Salut"}
     *             ),
     *             @OA\Property(
     *                 property="tags",
     *                 type="array",
     *                 @OA\Items(type="string", example="updated_tag")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=200, description="Translation updated"),
     *     @OA\Response(response=404, description="Translation not found"),
     *     @OA\Response(response=401, description="Unauthorized")
     * )
     */
    // Update translation
    public function update(Request $request, $id)
    {
        $translation = Translation::findOrFail($id);

        $validated = $request->validate([
            'key' => 'string|unique:translations,key,' . $id,
            'description' => 'nullable|string',
            'locales' => 'array',
            'tags' => 'array'
        ]);

        DB::transaction(function () use ($translation, $validated) {
            if (isset($validated['key'])) {
                $translation->key = $validated['key'];
            }
            if (array_key_exists('description', $validated)) {
                $translation->description = $validated['description'];
            }
            $translation->save();

            // Update locales
            if (!empty($validated['locales'])) {
                foreach ($validated['locales'] as $locale => $value) {
                    TranslationValue::updateOrCreate(
                        ['translation_id' => $translation->id, 'locale' => $locale],
                        ['value' => $value]
                    );
                }
            }

            // Update tags
            if (isset($validated['tags'])) {
                $tagIds = [];
                foreach ($validated['tags'] as $tagName) {
                    $tagIds[] = Tag::firstOrCreate(['name' => $tagName])->id;
                }
                $translation->tags()->sync($tagIds);
            }
        });

        return response()->json(['message' => 'Translation updated']);
    }

    /**
     * @OA\Delete(
     *     path="/api/translations/{id}",
     *     tags={"Translations"},
     *     summary="Delete a translation",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, description="Translation ID", @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Translation deleted"),
     *     @OA\Response(response=404, description="Translation not found"),
     *     @OA\Response(response=401, description="Unauthorized")
     * )
     */
    // Delete translation
    public function destroy($id)
    {
        Translation::findOrFail($id)->delete();
        return response()->json(['message' => 'Translation deleted']);
    }

    /**
     * @OA\Get(
     *     path="/api/translations/{id}",
     *     tags={"Translations"},
     *     summary="Get a single translation",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, description="Translation ID", @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Translation details"),
     *     @OA\Response(response=404, description="Translation not found"),
     *     @OA\Response(response=401, description="Unauthorized")
     * )
     */
    // Show single translation
    public function show($id)
    {
        $translation = Translation::with(['values', 'tags'])->findOrFail($id);
        return response()->json($translation);
    }

     /**
     * @OA\Get(
     *     path="/api/export/translations",
     *     tags={"Translations"},
     *     summary="Export translations",
     *     description="Export all translations, optionally filtered by locale",
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(name="locale", in="query", description="Filter by locale (e.g., en, fr)", @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="Exported translations"),
     *     @OA\Response(response=401, description="Unauthorized")
     * )
     */
    public function export(Request $request)
    {
        $locale = $request->get('locale'); // optional

        $query = Translation::select('translations.id', 'translations.key', 'translations.description')
            ->with([
                'values' => function ($q) use ($locale) {
                    if ($locale) {
                        $q->where('locale', $locale);
                    }
                }
            ])
            ->with('tags:id,name');

        // Stream response to handle large datasets
        $translations = $query->get()->map(function ($t) {
            return [
                'key' => $t->key,
                'description' => $t->description,
                'values' => $t->values->pluck('value', 'locale'),
                'tags' => $t->tags->pluck('name'),
            ];
        });

        return response()->json($translations);
    }
}
