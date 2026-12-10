@extends('layouts.app')

@section('content')
    {{-- Top Picks Section --}}
    <section class="mb-8">

        {{-- <h2 class="bg-primary text-white px-4 py-2 rounded-t-lg font-semibold">
            Top Picks
        </h2> --}}

        <x-section-title>Top Picks</x-section-title>

        <div class="bg-card p-4 grid md:grid-cols-3 gap-4 rounded-b-lg shadow">

            @for ($i = 0; $i < 3; $i++)
                <div class="bg-white rounded-lg overflow-hidden shadow-sm">
                    <img src="https://placehold.co/400x200" alt="Featured literary work placeholder" class="w-full">

                    <div class="p-4">
                        <h3 class="font-semibold text-lg">
                            Sample Policy Headline
                        </h3>

                        <p class="text-sm text-muted mt-2">
                            March 17, 2026 · Infrastructure
                        </p>
                    </div>
                </div>
            @endfor

        </div>
    </section>


    {{-- Main Grid Layout --}}
    <div class="grid md:grid-cols-3 gap-6">

        {{-- LEFT --}}
        <div class="md:col-span-2 space-y-6">

            <div class="bg-card rounded-lg shadow overflow-hidden">
                <img src="https://placehold.co/800x400" alt="Literary work placeholder" class="w-full">

                <div class="p-6">
                    <h2 class="text-2xl font-bold text-text">
                        Shaping India's Future
                    </h2>

                    <p class="text-muted mt-2">
                        Exploring India's path toward modern infrastructure...
                    </p>

                    <button class="mt-4 bg-darkBlue text-white px-4 py-2 rounded">
                        Read More →
                    </button>
                </div>
            </div>

        </div>

        {{-- RIGHT SIDEBAR --}}
        <div class="space-y-6">

            <div class="bg-card p-4 rounded-lg shadow">
                <h3 class="font-semibold mb-3">Transfers & Appointments</h3>

                <ul class="space-y-2 text-sm">
                    <li>Dinesh Kumar as Secretary</li>
                    <li>Arvind Singh as Tourism Secretary</li>
                </ul>

                <button class="mt-4 w-full bg-accent text-white py-2 rounded">
                    View All
                </button>
            </div>

        </div>

    </div>
@endsection
