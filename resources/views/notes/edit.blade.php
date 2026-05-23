@extends('layouts.app')

@section('title', 'Edit note')

@section('content')
    <div class="mx-auto max-w-2xl">
        <div class="mb-7">
            <h1 class="text-3xl font-semibold tracking-tight text-slate-900">Edit note</h1>
            <p class="mt-1 text-sm text-slate-500">Update your note details and color.</p>
        </div>

        <form method="POST" action="{{ route('notes.update', $note) }}" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            @csrf
            @include('notes._form', ['note' => $note])
        </form>
    </div>
@endsection
