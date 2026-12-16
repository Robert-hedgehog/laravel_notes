<?php

namespace App\Http\Controllers;

use App\Http\Requests\NoteRequest;
use App\Models\Note;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class NoteController extends Controller
{
    public function home(): View
    {
        return view('home');
    }

    public function page(): View
    {
        return view('notes.index', [
            'categories' => Note::categoryOptions(),
            'colors' => Note::colorOptions(),
            'priorities' => Note::priorityOptions(),
        ]);
    }

    public function index(): JsonResponse
    {
        return response()->json(
            Note::ordered()->get()
        );
    }

    public function store(NoteRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['is_pinned'] = $request->boolean('is_pinned');
        $data['is_done'] = $request->boolean('is_done');
        $data['tags'] = $data['tags'] ?? [];

        $note = Note::create($data);

        return response()->json($note, 201);
    }

    public function update(NoteRequest $request, Note $note): JsonResponse
    {
        $data = $request->validated();
        $data['is_pinned'] = $request->boolean('is_pinned');
        $data['is_done'] = $request->boolean('is_done');
        $data['tags'] = $data['tags'] ?? [];

        $note->update($data);

        return response()->json($note);
    }

    public function toggleDone(Note $note): JsonResponse
    {
        $note->is_done = ! $note->is_done;
        $note->save();

        return response()->json($note);
    }

    public function togglePin(Note $note): JsonResponse
    {
        $note->is_pinned = ! $note->is_pinned;
        $note->save();

        return response()->json($note);
    }

    public function destroy(Note $note): JsonResponse
    {
        $note->delete();

        return response()->json([
            'deleted' => true,
            'id' => $note->id,
        ]);
    }
}