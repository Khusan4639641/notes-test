@extends('layouts.app')

@section('title', 'Notes')

@section('content')
    <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-3xl font-semibold tracking-tight text-slate-900">Notes</h1>
            <p class="mt-1 text-sm text-slate-500">Keep your work notes organized and easy to find.</p>
        </div>
        <a href="{{ route('notes.create') }}" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700">
            Create note
        </a>
    </div>

    <form method="GET" action="{{ route('notes.index') }}" class="mt-8 flex flex-col gap-3 sm:flex-row">
        <label for="q" class="sr-only">Search notes by title</label>
        <input
            id="q"
            name="q"
            type="search"
            value="{{ $search }}"
            placeholder="Search by title..."
            class="w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm shadow-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 sm:max-w-md"
        >
        <button type="submit" class="rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
            Search
        </button>
        @if ($search !== '')
            <a href="{{ route('notes.index') }}" class="inline-flex items-center justify-center px-3 py-2.5 text-sm font-medium text-slate-500 hover:text-slate-800">
                Clear
            </a>
        @endif
    </form>

    <div class="mt-8 grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
        @forelse ($notes as $note)
            @php
                $isOverdue = $note->deadline_at?->lt(today()) ?? false;
                $isDueToday = $note->deadline_at?->isToday() ?? false;
            @endphp
            <article
                class="overflow-hidden rounded-xl border border-slate-200 shadow-sm transition"
                x-bind:class="done ? 'bg-slate-50 opacity-80' : 'bg-white'"
                x-data="{
                    pinned: @js($note->is_pinned),
                    done: @js($note->is_done),
                    pinLoading: false,
                    doneLoading: false,
                    error: '',
                    async togglePin() {
                        this.pinLoading = true;
                        this.error = '';

                        try {
                            const response = await fetch(@js(route('notes.toggle-pin', $note)), {
                                method: 'POST',
                                headers: {
                                    'Accept': 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                },
                            });
                            const result = await response.json();

                            if (! response.ok || ! result.success) {
                                throw new Error(result.message || 'Unable to update the note.');
                            }

                            this.pinned = result.is_pinned;
                        } catch (error) {
                            this.error = error.message || 'Unable to update the note.';
                        } finally {
                            this.pinLoading = false;
                        }
                    },
                    async toggleDone() {
                        this.doneLoading = true;
                        this.error = '';

                        try {
                            const response = await fetch(@js(route('notes.toggle-done', $note)), {
                                method: 'POST',
                                headers: {
                                    'Accept': 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                },
                            });
                            const result = await response.json();

                            if (! response.ok || ! result.success) {
                                throw new Error(result.message || 'Unable to update the note.');
                            }

                            this.done = result.is_done;
                        } catch (error) {
                            this.error = error.message || 'Unable to update the note.';
                        } finally {
                            this.doneLoading = false;
                        }
                    }
                }"
            >
                <div class="h-1.5" style="background-color: {{ $note->color }}"></div>
                <div class="flex min-h-64 flex-col p-5">
                    <div class="flex items-start justify-between gap-3">
                        <h2 class="break-words text-lg font-semibold text-slate-900">{{ $note->title }}</h2>
                        <span x-show="pinned" x-cloak class="shrink-0 text-indigo-600" aria-label="Pinned note" title="Pinned">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M14 3a1 1 0 0 1 .8.4l1.5 2a1 1 0 0 1-.1 1.3l-1.3 1.3v3.2l2.4 2.4a1 1 0 0 1-.7 1.7h-3.8l-4.1 5.3a.75.75 0 0 1-1.3-.7l2-4.6H5.8a1 1 0 0 1-.7-1.7l2.4-2.4V8L6.2 6.7a1 1 0 0 1-.1-1.3l1.5-2A1 1 0 0 1 8.4 3H14Z"/>
                            </svg>
                        </span>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <span
                            x-text="done ? 'Done' : 'In progress'"
                            x-bind:class="done ? 'bg-green-100 text-green-700' : 'bg-blue-100 text-blue-700'"
                            class="rounded-full px-2.5 py-1 text-xs font-semibold"
                        >
                            {{ $note->is_done ? 'Done' : 'In progress' }}
                        </span>
                        @if ($isOverdue)
                            <span
                                x-show="! done"
                                style="{{ $note->is_done ? 'display: none;' : '' }}"
                                class="rounded-full bg-red-100 px-2.5 py-1 text-xs font-semibold text-red-700"
                            >
                                Overdue
                            </span>
                        @elseif ($isDueToday)
                            <span
                                x-show="! done"
                                style="{{ $note->is_done ? 'display: none;' : '' }}"
                                class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-700"
                            >
                                Due today
                            </span>
                        @endif
                    </div>

                    <p
                        class="mt-3 grow whitespace-pre-wrap break-words text-sm leading-6"
                        x-bind:class="done ? 'text-slate-500' : 'text-slate-600'"
                    >{{ $note->content ?: 'No content' }}</p>

                    @if ($note->deadline_at)
                        <p
                            class="mt-4 text-sm font-medium"
                            x-bind:class="{
                                'text-green-700': done,
                                'text-red-700': ! done && @js($isOverdue),
                                'text-amber-700': ! done && @js($isDueToday),
                                'text-slate-500': ! done && ! @js($isOverdue) && ! @js($isDueToday),
                            }"
                        >
                            Deadline: {{ $note->deadline_at->format('Y-m-d') }}
                        </p>
                    @endif

                    <p class="mt-5 text-xs text-slate-400">
                        Updated {{ $note->updated_at->diffForHumans() }}
                    </p>

                    <p x-show="error" x-cloak x-text="error" class="mt-3 text-sm text-red-600" role="status"></p>

                    <div class="mt-5 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-4">
                        <button
                            type="button"
                            x-on:click="togglePin()"
                            x-bind:disabled="pinLoading"
                            x-bind:aria-label="pinned ? 'Unpin note' : 'Pin note'"
                            class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-50 disabled:cursor-wait disabled:opacity-50"
                        >
                            <span x-show="! pinLoading" x-text="pinned ? 'Unpin' : 'Pin'"></span>
                            <span x-show="pinLoading" x-cloak>Saving...</span>
                        </button>
                        <button
                            type="button"
                            x-on:click="toggleDone()"
                            x-bind:disabled="doneLoading"
                            x-bind:aria-label="done ? 'Mark note as in progress' : 'Mark note as done'"
                            class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-50 disabled:cursor-wait disabled:opacity-50"
                        >
                            <span x-show="! doneLoading" x-text="done ? 'Reopen' : 'Complete'"></span>
                            <span x-show="doneLoading" x-cloak>Saving...</span>
                        </button>
                        <a href="{{ route('notes.edit', $note) }}" class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-50">
                            Edit
                        </a>
                        <form method="POST" action="{{ route('notes.destroy', $note) }}" onsubmit="return confirm('Delete this note?')">
                            @csrf
                            <button type="submit" class="rounded-lg border border-red-200 px-3 py-2 text-sm font-medium text-red-600 transition hover:bg-red-50">
                                Delete
                            </button>
                        </form>
                    </div>
                </div>
            </article>
        @empty
            <div class="col-span-full rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center">
                <h2 class="text-lg font-semibold text-slate-800">
                    {{ $search !== '' ? 'No matching notes found' : 'No notes yet' }}
                </h2>
                <p class="mt-2 text-sm text-slate-500">
                    {{ $search !== '' ? 'Try another title search.' : 'Create your first note to get started.' }}
                </p>
                @if ($search === '')
                    <a href="{{ route('notes.create') }}" class="mt-6 inline-flex rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700">
                        Create note
                    </a>
                @endif
            </div>
        @endforelse
    </div>

    @if ($notes->hasPages())
        <div class="mt-8">
            {{ $notes->links() }}
        </div>
    @endif
@endsection
