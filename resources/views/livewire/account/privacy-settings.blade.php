<div class="max-w-2xl space-y-14">
    <form wire:submit="save" novalidate>
        <h2 class="font-display mb-6 text-2xl">Your choices</h2>
        <div class="divide-y divide-base-300 rounded-box border border-base-300">
            <label class="flex cursor-pointer items-start justify-between gap-6 px-5 py-5">
                <span>
                    <span class="block font-medium">The network may contact me about opportunities</span>
                    <span class="mt-1 block text-[14px] text-muted">Administrators can email or call you when your expertise matches a need.</span>
                </span>
                <input type="checkbox" wire:model="contactable_by_gspn" class="toggle toggle-primary mt-1" @disabled($deletionRequestedAt)>
            </label>
            <label class="flex cursor-pointer items-start justify-between gap-6 px-5 py-5">
                <span>
                    <span class="block font-medium">Send me updates from the network</span>
                    <span class="mt-1 block text-[14px] text-muted">Occasional news about the network. Every email has an unsubscribe link.</span>
                </span>
                <input type="checkbox" wire:model="newsletter_opt_in" class="toggle toggle-primary mt-1" @disabled($deletionRequestedAt)>
            </label>
            <label class="flex cursor-pointer items-start justify-between gap-6 px-5 py-5">
                <span>
                    <span class="block font-medium">Share my profile with approved partner organisations</span>
                    <span class="mt-1 block text-[14px] text-muted">Not in use yet. If the network later lets approved institutions search the network, only members who turn this on will be included.</span>
                </span>
                <input type="checkbox" wire:model="share_with_partners" class="toggle toggle-primary mt-1" @disabled($deletionRequestedAt)>
            </label>
        </div>
        @unless ($deletionRequestedAt)
            <x-save-bar :saved="$saved" label="Save choices" />
        @endunless
    </form>

    <section>
        <h2 class="font-display text-2xl">Your data</h2>
        <p class="mt-3 text-muted">Download everything we hold about you as a JSON file.</p>
        <a href="{{ route('account.data') }}" class="btn mt-5 h-10 border-base-300 bg-base-100 font-normal">
            <x-lucide-download class="size-4" stroke-width="1.75" /> Download my data
        </a>
    </section>

    @if ($history->isNotEmpty())
        <section>
            <h2 class="font-display text-2xl">Consent history</h2>
            <ul class="mt-5 divide-y divide-base-300 text-[15px]">
                @foreach ($history as $entry)
                    <li class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1 py-3">
                        <span>
                            <span @class(['font-medium', 'text-success' => $entry->granted, 'text-muted' => ! $entry->granted])>{{ $entry->granted ? 'Agreed' : 'Withdrew' }}:</span>
                            {{ $entry->type->getLabel() }}
                        </span>
                        <span class="text-sm text-hint">{{ $entry->created_at->format('j M Y, H:i') }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="rounded-box border border-error/30 p-6">
        <h2 class="font-sans text-lg font-semibold tracking-normal text-error">Withdraw consent and delete my account</h2>
        @if ($deletionRequestedAt)
            <p class="mt-3 text-[15px] text-muted">
                You asked for your account to be deleted on {{ $deletionRequestedAt->format('j F Y') }}. An administrator will remove your profile,
                uploads and contact records within 30 days. To cancel, use the <a href="{{ route('contact') }}" class="link-quiet">contact form</a>.
            </p>
        @else
            <p class="mt-3 text-[15px] text-muted">
                This withdraws all your consents immediately and asks an administrator to delete your profile, uploads and contact records within 30 days.
            </p>
            <button type="button" wire:click="requestDeletion"
                wire:confirm="This withdraws your consent and asks us to delete your account. Continue?"
                class="btn btn-outline btn-error mt-5 h-10">
                Request deletion
            </button>
        @endif
    </section>
</div>
