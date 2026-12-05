<x-layouts.public
    title="Register your profile"
    description="Join the Global Scholars & Professionals Network. Registration takes about a minute; you can complete your profile afterwards, at your own pace."
>
    <section class="section pt-12 md:pt-20">
        <div class="container-page grid gap-14 lg:grid-cols-[1fr_1.6fr] lg:gap-20">
            <div class="lg:sticky lg:top-10 lg:self-start">
                <p class="eyebrow">Join the network</p>
                <h1 class="mt-5 text-[2.5rem] leading-[1.1] md:text-[3.25rem]">Register your profile</h1>
                <p class="mt-6 text-lg text-muted">About a minute: your account, and where you’re from. Once you’re in, we’ll walk you through the rest of your profile, one short step at a time. Save and come back whenever you like.</p>
                <ul class="mt-10 space-y-4 text-[15px] text-muted">
                    <li class="flex gap-3"><x-lucide-lock-keyhole class="mt-0.5 size-5 shrink-0 text-primary" stroke-width="1.5" />Your phone and email are never public.</li>
                    <li class="flex gap-3"><x-lucide-check class="mt-0.5 size-5 shrink-0 text-primary" stroke-width="1.5" />You choose whether GSPN may contact you.</li>
                    <li class="flex gap-3"><x-lucide-circle-check class="mt-0.5 size-5 shrink-0 text-primary" stroke-width="1.5" />You can download or delete your data any time.</li>
                </ul>
                <p class="mt-10 text-[15px] text-muted">Already registered? <a href="{{ route('login') }}" class="link-quiet">Sign in</a></p>
            </div>

            <livewire:register-form />
        </div>
    </section>
</x-layouts.public>
