<?php

namespace App\Modules\Shared\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

abstract class ApiResourceController extends Controller
{
    /** @return class-string<Model> */
    abstract protected function modelClass(): string;

    abstract protected function rules(Request $request, ?Model $model = null): array;

    /** Relaciones a precargar en las listas. */
    protected array $with = [];

    /** Columnas para búsqueda libre (parámetro ?search=). */
    protected array $searchable = [];

    /** Columnas permitidas como filtro exacto (?campo=valor). */
    protected array $filters = [];

    protected string $orderBy = 'id';

    protected string $orderDir = 'desc';

    public function index(Request $request): JsonResponse
    {
        $query = ($this->modelClass())::query()->with($this->with);

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                foreach ($this->searchable as $column) {
                    $q->orWhere($column, 'like', "%{$search}%");
                }
            });
        }

        foreach ($this->filters as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->query($filter));
            }
        }

        $data = $query->orderBy($this->orderBy, $this->orderDir)->get();

        return response()->json(['data' => $data]);
    }

    public function show(int $id): JsonResponse
    {
        $record = ($this->modelClass())::with($this->with)->findOrFail($id);

        return response()->json(['data' => $record]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->transform($request->validate($this->rules($request)), null);
        $record = ($this->modelClass())::create($validated);
        $this->afterSave($record, $validated);

        return response()->json(['data' => $record->fresh($this->with), 'message' => 'Registro creado correctamente.'], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $record = ($this->modelClass())::findOrFail($id);
        $validated = $this->transform($request->validate($this->rules($request, $record)), $record);
        $record->update($validated);
        $this->afterSave($record, $validated);

        return response()->json(['data' => $record->fresh($this->with), 'message' => 'Registro actualizado correctamente.']);
    }

    /** Permite ajustar los datos validados antes de guardar. */
    protected function transform(array $data, ?Model $model): array
    {
        return $data;
    }

    /** Lógica posterior al guardado (por ejemplo, sincronizar relaciones). */
    protected function afterSave(Model $record, array $data): void
    {
        //
    }

    public function destroy(int $id): JsonResponse
    {
        $record = ($this->modelClass())::findOrFail($id);
        $record->delete();

        return response()->json(['message' => 'Registro eliminado correctamente.']);
    }
}
