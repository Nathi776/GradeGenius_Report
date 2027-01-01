@extends('layouts.parent', ['title' => 'Notification Settings', 'active' => 'settings'])

@section('parent-content')
    <div class="mx-auto max-w-2xl space-y-5">
        <header class="gg-brutal-card rounded-3xl p-5 sm:p-6">
            <p class="text-xs font-semibold uppercase tracking-wider text-muted">Account</p>
            <h1 class="mt-1 text-2xl font-bold text-ink sm:text-3xl">Notification settings</h1>
            <p class="mt-2 text-sm text-muted">Choose whether GradeGenius sends a WhatsApp alert for account and learning updates.</p>
        </header>

        @if (session('status'))
            <div class="rounded-2xl border border-good/40 bg-good/15 p-4 text-sm font-semibold text-ink" role="alert">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('parent.notification-settings.update') }}" class="gg-brutal-card space-y-5 rounded-3xl p-5 sm:p-6">
            @csrf
            @method('PUT')

            <div>
                <label for="whatsapp_number" class="block text-sm font-semibold text-ink">WhatsApp number, with country code</label>
                <input id="whatsapp_number"
                    name="whatsapp_number"
                    type="tel"
                    inputmode="tel"
                    autocomplete="tel"
                    placeholder="+27821234567"
                    value="{{ old('whatsapp_number', $parent->whatsapp_number) }}"
                    class="mt-2 w-full rounded-xl border-2 border-line bg-card px-3.5 py-2.5 text-sm text-ink focus:border-black focus:outline-none">
                @error('whatsapp_number')
                    <p class="mt-2 text-sm font-semibold text-bad">{{ $message }}</p>
                @enderror
            </div>

            <label class="flex items-start gap-3 rounded-2xl border border-line bg-card-2 p-4">
                <input type="checkbox"
                    name="whatsapp_opt_in"
                    value="1"
                    @checked(old('whatsapp_opt_in', $parent->whatsapp_opt_in_at !== null))
                    class="mt-0.5 size-4 rounded border-line text-blue focus:ring-blue">
                <span>
                    <span class="block text-sm font-semibold text-ink">Send me WhatsApp alerts</span>
                    <span class="mt-1 block text-sm text-muted">Alerts never contain marks or private message text.</span>
                </span>
            </label>

            <button type="submit" class="gg-button gg-button-primary px-4 py-2.5 text-sm font-semibold">
                Save notification settings
            </button>
        </form>
    </div>
@endsection
