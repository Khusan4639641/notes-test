<?php

namespace App\Http\Controllers;

use App\Models\Note;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NoteController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $notes = $request->user()->notes()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where('title', 'like', '%'.$search.'%');
            })
            ->orderByDesc('is_pinned')
            ->orderByDesc('updated_at')
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('notes.index', compact('notes', 'search'));
    }

    public function create(): View
    {
        return view('notes.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateNote($request);

        $request->user()->notes()->create($data);

        return redirect()
            ->route('notes.index')
            ->with('success', 'Note created successfully.');
    }

    public function edit(Request $request, Note $note): View
    {
        return view('notes.edit', ['note' => $this->ownedNote($request, $note)]);
    }

    public function update(Request $request, Note $note): RedirectResponse
    {
        $this->ownedNote($request, $note)->update($this->validateNote($request));

        return redirect()
            ->route('notes.index')
            ->with('success', 'Note updated successfully.');
    }

    public function destroy(Request $request, Note $note): RedirectResponse
    {
        $this->ownedNote($request, $note)->delete();

        return redirect()
            ->route('notes.index')
            ->with('success', 'Note deleted successfully.');
    }

    public function togglePin(Request $request, Note $note): JsonResponse
    {
        $note = $this->ownedNote($request, $note);
        $note->update(['is_pinned' => ! $note->is_pinned]);

        return response()->json([
            'success' => true,
            'is_pinned' => $note->is_pinned,
            'message' => $note->is_pinned ? 'Note pinned successfully.' : 'Note unpinned successfully.',
        ]);
    }

    public function toggleDone(Request $request, Note $note): JsonResponse
    {
        $note = $this->ownedNote($request, $note);
        $note->update(['is_done' => ! $note->is_done]);

        return response()->json([
            'success' => true,
            'is_done' => $note->is_done,
            'message' => $note->is_done ? 'Note marked as done.' : 'Note marked as in progress.',
        ]);
    }

    /**
     * @return array{title: string, content: ?string, color: string, deadline_at: ?string, is_done: bool}
     */
    private function validateNote(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['nullable', 'string'],
            'color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'deadline_at' => ['nullable', 'date'],
            'is_done' => ['nullable', 'boolean'],
        ]);

        $data['color'] ??= '#6366f1';
        $data['is_done'] = $request->boolean('is_done');

        return $data;
    }

    private function ownedNote(Request $request, Note $note): Note
    {
        return $request->user()->notes()->findOrFail($note->getKey());
    }
}
