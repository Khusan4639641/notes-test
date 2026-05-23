@php
    $colors = ['#6366f1', '#22c55e', '#f97316', '#ec4899', '#06b6d4', '#ef4444'];
    $selectedColor = old('color', $note?->color ?? '#6366f1');
@endphp

<div class="space-y-6" x-data="{ color: @js($selectedColor) }">
    <div>
        <label for="title" class="block text-sm font-medium text-slate-700">Title</label>
        <input
            id="title"
            name="title"
            type="text"
            value="{{ old('title', $note?->title) }}"
            required
            maxlength="255"
            autofocus
            class="mt-2 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm shadow-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200"
        >
        @error('title')
            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="content" class="block text-sm font-medium text-slate-700">Content</label>
        <textarea
            id="content"
            name="content"
            rows="8"
            class="mt-2 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm shadow-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200"
            placeholder="Add details for this note..."
        >{{ old('content', $note?->content) }}</textarea>
        @error('content')
            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid gap-6 sm:grid-cols-2 sm:items-end">
        <div>
            <label for="deadline_at" class="block text-sm font-medium text-slate-700">Deadline</label>
            <input
                id="deadline_at"
                name="deadline_at"
                type="date"
                value="{{ old('deadline_at', $note?->deadline_at?->format('Y-m-d')) }}"
                class="mt-2 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm shadow-sm outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200"
            >
            @error('deadline_at')
                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <input type="hidden" name="is_done" value="0">
            <label class="flex items-center gap-3 rounded-lg border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm font-medium text-slate-700">
                <input
                    name="is_done"
                    type="checkbox"
                    value="1"
                    @checked((bool) old('is_done', $note?->is_done ?? false))
                    class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                >
                Mark as done
            </label>
            @error('is_done')
                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <fieldset>
        <legend class="block text-sm font-medium text-slate-700">Color</legend>
        <input type="hidden" name="color" x-model="color">
        <div class="mt-3 flex flex-wrap gap-3">
            @foreach ($colors as $color)
                <button
                    type="button"
                    x-on:click="color = '{{ $color }}'"
                    x-bind:class="color === '{{ $color }}' ? 'ring-2 ring-offset-2 ring-slate-700' : 'hover:scale-105'"
                    class="h-9 w-9 rounded-full transition"
                    style="background-color: {{ $color }}"
                    aria-label="Select color {{ $color }}"
                ></button>
            @endforeach
        </div>
        @error('color')
            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </fieldset>

    <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-6 sm:flex-row sm:justify-end">
        <a href="{{ route('notes.index') }}" class="inline-flex justify-center rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
            Cancel
        </a>
        <button type="submit" class="inline-flex justify-center rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-700">
            Save
        </button>
    </div>
</div>
