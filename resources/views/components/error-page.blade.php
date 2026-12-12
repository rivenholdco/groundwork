@props(['title'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="flex min-h-svh items-center bg-white text-zinc-900 antialiased dark:bg-zinc-900 dark:text-zinc-100">
        <main class="mx-auto w-full max-w-lg px-6 py-16">
            <x-app-logo-icon class="size-12" />
            <h1 class="mt-6 text-3xl font-semibold tracking-tight">{{ $title }}</h1>
            <p class="mt-3 text-lg text-zinc-600 dark:text-zinc-300">{{ $slot }}</p>
            <flux:button class="mt-8" variant="primary" :href="url('/')">{{ __('Go to the start page') }}</flux:button>
        </main>
    </body>
</html>
