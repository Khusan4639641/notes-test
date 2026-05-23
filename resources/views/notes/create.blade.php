@extends('layouts.app')

@section('title', 'Create note')

@section('content')
    <div class="mx-auto max-w-2xl">
        <div class="mb-7">
            <h1 class="text-3xl font-semibold tracking-tight text-slate-900">Create note</h1>
            <p class="mt-1 text-sm text-slate-500">Capture information for later reference.</p>
        </div>

        <form method="POST" action="{{ route('notes.store') }}" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            @csrf
            @include('notes._form', ['note' => null])
        </form>
    </div>
@endsection
