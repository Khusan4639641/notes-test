@extends('layouts.app')

@section('title', 'Internal Notes System')

@section('content')
    <section class="flex min-h-[calc(100vh-12rem)] items-center justify-center py-10">
        <div class="w-full max-w-2xl rounded-3xl border border-slate-200 bg-white px-6 py-14 text-center shadow-sm sm:px-12 sm:py-20">
            <p class="text-sm font-semibold uppercase tracking-[0.22em] text-indigo-600">Notes Module</p>
            <h1 class="mt-4 text-4xl font-bold tracking-tight text-slate-900 sm:text-5xl">Internal Notes System</h1>
            <p class="mx-auto mt-5 max-w-lg text-base leading-7 text-slate-600 sm:text-lg">
                A simple notes module for employees to organize work, deadlines, and completed tasks.
            </p>

            <div class="mt-10 flex flex-col justify-center gap-3 sm:flex-row">
                <a href="{{ route('login') }}" class="rounded-lg bg-indigo-600 px-6 py-3 text-sm font-semibold text-white transition hover:bg-indigo-700">
                    Login
                </a>
                @if (Route::has('register'))
                    <a href="{{ route('register') }}" class="rounded-lg border border-slate-300 bg-white px-6 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                        Register
                    </a>
                @endif
            </div>
        </div>
    </section>
@endsection
