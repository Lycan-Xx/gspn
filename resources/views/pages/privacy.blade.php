@php
    $controller = config('gspn.data_controller');
    $privacyEmail = config('gspn.privacy_email');
    $version = config('gspn.policy_version');
@endphp

<x-layouts.public
    title="Privacy policy"
    description="How the Global Scholars & Professionals Network collects, uses, stores and protects members’ personal data under the Nigeria Data Protection Act 2023."
>
    <article class="section pt-12 md:pt-20">
        <div class="container-page">
            <div class="measure">
                <p class="eyebrow">Privacy policy</p>
                <h1 class="mt-5 text-[2.5rem] leading-[1.1] md:text-[3.25rem]">How we look after your data</h1>
                <p class="mt-6 text-lg text-muted">
                    This policy explains what personal data the Global Scholars &amp; Professionals Network collects, why, who can see it,
                    how long we keep it, and the rights you have under the Nigeria Data Protection Act 2023 (NDPA).
                </p>

                <div class="prose-gspn mt-14 space-y-12">
                    <section>
                        <h2>1. Who is responsible for your data</h2>
                        <p>The data controller is <strong>{{ $controller }}</strong>, which operates the network. For any privacy question or request, contact
                            <a class="link-quiet" href="mailto:{{ $privacyEmail }}">{{ $privacyEmail }}</a>.</p>
                    </section>

                    <section>
                        <h2>2. What we collect</h2>
                        <ul>
                            <li><strong>Identity and contact:</strong> your name, email address, phone number and preferred contact method.</li>
                            <li><strong>Origin and residence:</strong> your Adamawa Local Government Area and town of origin, and your country and city of residence.</li>
                            <li><strong>Professional details:</strong> qualifications, institutions, certifications, memberships, sector, specialisation, skills, experience, job title, employer (optional), biography, achievements, publications and professional links.</li>
                            <li><strong>Contribution and availability:</strong> how you are willing to contribute and when you are available.</li>
                            <li><strong>Optional items:</strong> gender, a profile photo and certificates you upload for verification.</li>
                            <li><strong>Records we keep about your choices:</strong> each consent you give or withdraw, with the date, policy version and the IP address it came from.</li>
                        </ul>
                        <p>We do not collect national identity numbers, passport numbers, dates of birth or any information about political affiliation.</p>
                    </section>

                    <section>
                        <h2>3. Why we use it, and our lawful basis</h2>
                        <p>We process your data on the basis of your <strong>consent</strong>, which you give when you register. We use it to:</p>
                        <ul>
                            <li>maintain a database of Adamawa professionals and their expertise;</li>
                            <li>find suitable members when a development initiative needs particular expertise, and contact them if they have agreed to be contacted;</li>
                            <li>send you updates about the network if you have opted in;</li>
                            <li>produce anonymous statistics, such as the number of members by country or sector;</li>
                            <li>keep the platform secure and prevent misuse.</li>
                        </ul>
                    </section>

                    <section>
                        <h2>4. Who can see your data</h2>
                        <p>Only the network’s authorised administrators can see member profiles. Your phone number and email address are never shown on any public page.
                            The public website shows only anonymous, aggregated numbers.</p>
                        <p>If the network later allows approved partner organisations to search the network, they will only see members who have separately agreed to it, and only the details those members chose to share.</p>
                    </section>

                    <section>
                        <h2>5. Service providers</h2>
                        <p>We use trusted providers to run the platform. They process data only on our instructions:</p>
                        <ul>
                            <li>Truehost Nigeria (website hosting);</li>
                            <li>Neon (database hosting);</li>
                            <li>Resend (email delivery);</li>
                            <li>Cloudflare (security, content delivery and private file storage).</li>
                        </ul>
                        <p>Some of these providers store data on servers outside Nigeria. Where that happens, we rely on providers that apply appropriate security and data protection safeguards, as the NDPA requires.</p>
                    </section>

                    <section>
                        <h2>6. How long we keep it</h2>
                        <p>We keep your data while your account is active. If you withdraw consent or ask us to delete your account, we delete your profile, uploads and contact records within 30 days.
                            Encrypted backups are kept for 14 days, so deleted data disappears from backups within that period.</p>
                    </section>

                    <section>
                        <h2>7. Your rights</h2>
                        <p>Under the NDPA you can:</p>
                        <ul>
                            <li>see the data we hold about you, and download it from your account;</li>
                            <li>correct anything that is inaccurate, directly in your account;</li>
                            <li>withdraw consent and ask for your data to be deleted;</li>
                            <li>object to particular uses, such as receiving updates;</li>
                            <li>complain to the Nigeria Data Protection Commission (NDPC) if you believe your data has been mishandled.</li>
                        </ul>
                        <p>To make a request, use the privacy settings in your account or email <a class="link-quiet" href="mailto:{{ $privacyEmail }}">{{ $privacyEmail }}</a>.</p>
                    </section>

                    <section>
                        <h2>8. Emails</h2>
                        <p>Invitation and update emails always include an unsubscribe link. Unsubscribing stops those emails immediately; it doesn’t delete your profile.</p>
                    </section>

                    <section>
                        <h2>9. Security</h2>
                        <p>All traffic is encrypted with HTTPS. Passwords are stored as one-way hashes. Administrators must sign in with a one-time code.
                            Uploaded certificates are stored privately and can only be opened by administrators through short-lived links. Administrative actions are logged.</p>
                    </section>

                    <section>
                        <h2>10. Cookies</h2>
                        <p>We use only the cookies needed to keep you signed in and protect forms. We don’t use advertising or tracking cookies.</p>
                    </section>

                    <section>
                        <h2>11. Changes to this policy</h2>
                        <p>If we change this policy in a way that affects how your data is used, we will tell members by email and, where needed, ask for consent again.</p>
                    </section>
                </div>

                <p class="mt-16 border-t border-base-300 pt-6 text-sm text-hint">Policy version {{ $version }}</p>
            </div>
        </div>
    </article>
</x-layouts.public>
