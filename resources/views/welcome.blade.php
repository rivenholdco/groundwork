<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head', ['title' => __('A tutor that only knows what you\'re studying')])
    </head>
    <body class="min-h-screen bg-white text-zinc-900 antialiased dark:bg-zinc-900 dark:text-zinc-100">
        <header class="mx-auto flex max-w-6xl items-center justify-between px-6 py-6">
            <x-app-logo href="{{ route('home') }}" />

            <div class="flex items-center gap-3">
                <x-language-switch />

                @auth
                    <flux:button :href="route('materials.index')" size="sm">{{ __('My materials') }}</flux:button>
                @else
                    <flux:button :href="route('login')" size="sm" variant="ghost">{{ __('Log in') }}</flux:button>
                @endauth
            </div>
        </header>

        <main class="mx-auto max-w-6xl px-6 pb-20 pt-10 sm:pt-16">
            <div class="grid items-center gap-12 lg:grid-cols-2">
                <div>
                    <h1 class="text-4xl font-semibold tracking-tight sm:text-6xl">
                        {{ __('A tutor that only knows what you\'re studying.') }}
                    </h1>
                    <p class="mt-6 max-w-xl text-lg text-zinc-600 dark:text-zinc-300">
                        {{ __('Chatbots answer from the internet. Groundwork answers from your notes, marks you against them, and shows you the line.') }}
                    </p>

                    <div class="mt-8 flex flex-wrap gap-3">
                        @auth
                            <flux:button :href="route('materials.index')" variant="primary">{{ __('Continue studying') }}</flux:button>
                        @else
                            <form method="POST" action="{{ route('guest.store') }}">
                                @csrf
                                <flux:button type="submit" variant="primary">{{ __('Try it now') }}</flux:button>
                            </form>
                            <form method="POST" action="{{ route('demo.store') }}">
                                @csrf
                                <flux:button type="submit">{{ __('Open the demo') }}</flux:button>
                            </form>
                        @endauth
                    </div>
                    @guest
                        <p class="mt-3 text-sm text-zinc-500 dark:text-zinc-400">{{ __('No sign-up. Your guest account is private to you.') }}</p>
                    @endguest
                </div>

                <x-marked-example />
            </div>

            <ol class="mt-16 grid gap-8 border-t border-zinc-200 pt-10 sm:grid-cols-3 dark:border-zinc-700">
                @foreach ([
                    __('Upload') => __('Add a PDF or paste your notes. Groundwork splits them into topics.'),
                    __('Answer') => __('Explain, predict and spot mistakes. Your answer is marked against your own material.'),
                    __('Know what to revise') => __('See the exact line you missed, and practise the topics you are weak at.'),
                ] as $step => $description)
                    <li>
                        <span class="text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ $loop->iteration }}</span>
                        <h2 class="mt-1 text-lg font-semibold">{{ $step }}</h2>
                        <p class="mt-1 text-zinc-600 dark:text-zinc-300">{{ $description }}</p>
                    </li>
                @endforeach
            </ol>

            <p class="mt-12 text-sm text-zinc-500 dark:text-zinc-400">
                {{ __('We never store your file. Delete anything, any time. Guest accounts are deleted after :days days without a visit.', ['days' => config('groundwork.guest_retention_days')]) }}
                <a href="https://github.com/rivenholdco/groundwork" class="underline">{{ __('Source code on GitHub') }}</a>
            </p>
        </main>

        @fluxScripts
    </body>
</html>
