@extends('layouts.admin')

@section('title', 'Website settings')

@section('content')
    <div class="portal-page">
        <div class="portal-page-heading">
            <div>
                <p class="portal-kicker">Website content</p>
                <h1>Global website settings</h1>
                <p>Manage the shared brand, navigation, contact and footer text used across the public website.</p>
            </div>
            <a class="portal-secondary-button" href="{{ route('site.home') }}" target="_blank">View website</a>
        </div>

        <form class="portal-form" method="POST" action="{{ route('admin.site-settings.update') }}">
            @csrf
            @method('PATCH')

            <div class="settings-grid">
                <section class="portal-panel">
                    <div class="portal-panel__heading"><div><h2>Brand identity</h2><p>Used in the website, admin portal and client portal.</p></div></div>
                    <div class="portal-form-grid">
                        <label class="is-wide"><span>Business name</span><input name="content[brand][name]" value="{{ old('content.brand.name', data_get($content, 'brand.name')) }}" required></label>
                        <label><span>Short brand name</span><input name="content[brand][short_name]" value="{{ old('content.brand.short_name', data_get($content, 'brand.short_name')) }}" required></label>
                        <label><span>Second line</span><input name="content[brand][suffix]" value="{{ old('content.brand.suffix', data_get($content, 'brand.suffix')) }}"></label>
                        <label><span>Brand mark</span><input name="content[brand][mark]" value="{{ old('content.brand.mark', data_get($content, 'brand.mark')) }}" maxlength="8" required></label>
                    </div>
                </section>

                <section class="portal-panel">
                    <div class="portal-panel__heading"><div><h2>Header navigation</h2><p>Edit the labels shown in the main website menu.</p></div></div>
                    <div class="portal-form-grid">
                        @foreach (['home_label' => 'Home', 'frameworks_label' => 'Frameworks', 'services_label' => 'Services', 'case_studies_label' => 'Case studies', 'insights_label' => 'Insights', 'about_label' => 'About', 'contact_label' => 'Contact', 'portal_label' => 'Portal', 'cta_label' => 'Primary action'] as $key => $label)
                            <label><span>{{ $label }}</span><input name="content[header][{{ $key }}]" value="{{ old('content.header.'.$key, data_get($content, 'header.'.$key)) }}" required></label>
                        @endforeach
                        @foreach (['home_href' => 'Home destination', 'frameworks_href' => 'Frameworks destination', 'services_href' => 'Services destination', 'case_studies_href' => 'Case studies destination', 'insights_href' => 'Insights destination', 'about_href' => 'About destination', 'contact_href' => 'Contact destination', 'portal_href' => 'Portal destination', 'cta_href' => 'Primary action destination'] as $key => $label)
                            <label><span>{{ $label }}</span><input name="content[header][{{ $key }}]" value="{{ old('content.header.'.$key, data_get($content, 'header.'.$key)) }}" required></label>
                        @endforeach
                    </div>
                </section>

                <section class="portal-panel">
                    <div class="portal-panel__heading"><div><h2>Footer navigation</h2><p>Framework and service dropdowns are generated from the unified catalogue.</p></div></div>
                    @foreach (['footer_items' => 'Footer navigation'] as $group => $label)
                        @php
                            $menuItems = collect(data_get($content, 'navigation.'.$group, []))
                                ->concat([['label' => '', 'href' => ''], ['label' => '', 'href' => '']])
                                ->values();
                        @endphp
                        <div class="settings-repeaters">
                            <h3>{{ $label }}</h3>
                            @foreach ($menuItems as $index => $item)
                                <div class="page-item-grid">
                                    <input name="content[navigation][{{ $group }}][{{ $index }}][label]" value="{{ old('content.navigation.'.$group.'.'.$index.'.label', $item['label'] ?? '') }}" placeholder="Link label">
                                    <input name="content[navigation][{{ $group }}][{{ $index }}][href]" value="{{ old('content.navigation.'.$group.'.'.$index.'.href', $item['href'] ?? '') }}" placeholder="/destination">
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </section>

                <section class="portal-panel">
                    <div class="portal-panel__heading"><div><h2>Footer content</h2><p>Shared closing copy shown on every public page.</p></div></div>
                    <div class="portal-form-grid">
                        <label class="is-wide"><span>Business summary</span><textarea name="content[footer][summary]" rows="4" required>{{ old('content.footer.summary', data_get($content, 'footer.summary')) }}</textarea></label>
                        <label><span>Navigation heading</span><input name="content[footer][navigation_heading]" value="{{ old('content.footer.navigation_heading', data_get($content, 'footer.navigation_heading')) }}" required></label>
                        <label><span>Closing tagline</span><input name="content[footer][tagline]" value="{{ old('content.footer.tagline', data_get($content, 'footer.tagline')) }}" required></label>
                        <label class="is-wide"><span>Copyright text</span><input name="content[footer][copyright]" value="{{ old('content.footer.copyright', data_get($content, 'footer.copyright')) }}" required></label>
                    </div>
                </section>

                <section class="portal-panel">
                    <div class="portal-panel__heading"><div><h2>Contact details</h2><p>Public contact information displayed in the footer.</p></div></div>
                    <div class="portal-form-grid">
                        <label class="is-wide"><span>Email address</span><input type="email" name="content[contact][email]" value="{{ old('content.contact.email', data_get($content, 'contact.email')) }}"></label>
                    </div>
                    <div class="settings-repeaters">
                        @foreach (data_get($content, 'contact.phones', []) as $index => $phone)
                            <div class="page-item-grid">
                                <input name="content[contact][phones][{{ $index }}][label]" value="{{ old('content.contact.phones.'.$index.'.label', $phone['label'] ?? '') }}" placeholder="Office or region">
                                <input name="content[contact][phones][{{ $index }}][number]" value="{{ old('content.contact.phones.'.$index.'.number', $phone['number'] ?? '') }}" placeholder="Telephone number">
                            </div>
                        @endforeach
                    </div>
                </section>

                <section class="portal-panel">
                    <div class="portal-panel__heading">
                        <div>
                            <h2>Frameworks &amp; Standards</h2>
                            <p>Frameworks are now managed in their own dedicated section with full CRUD support.</p>
                        </div>
                        <a class="portal-secondary-button" href="{{ route('admin.frameworks.index') }}">Manage frameworks</a>
                    </div>
                </section>

                <section class="portal-panel">
                    <div class="portal-panel__heading">
                        <div><h2>Consulting services</h2><p>Services are managed once and automatically reused across the website.</p></div>
                        <a class="portal-secondary-button" href="{{ route('admin.services.index') }}">Manage services</a>
                    </div>
                </section>

                <section class="portal-panel">
                    <div class="portal-panel__heading"><div><h2>Client testimonials</h2><p>Manage client reviews shown on the public website. Only testimonials with a quote will be saved.</p></div></div>
                    <div class="settings-repeaters">
                        <div data-repeater="testimonials">
                            @foreach (data_get($content, 'testimonials', []) as $index => $testimonial)
                                <div class="page-item-grid page-item-grid--links">
                                    <textarea name="content[testimonials][{{ $index }}][quote]" rows="2" placeholder="Quote">{{ old('content.testimonials.'.$index.'.quote', $testimonial['quote'] ?? '') }}</textarea>
                                    <input name="content[testimonials][{{ $index }}][name]" value="{{ old('content.testimonials.'.$index.'.name', $testimonial['name'] ?? '') }}" placeholder="Author name">
                                    <input name="content[testimonials][{{ $index }}][company]" value="{{ old('content.testimonials.'.$index.'.company', $testimonial['company'] ?? '') }}" placeholder="Company">
                                    <input name="content[testimonials][{{ $index }}][role]" value="{{ old('content.testimonials.'.$index.'.role', $testimonial['role'] ?? '') }}" placeholder="Role (optional)">
                                    <button type="button" class="repeater-remove-btn" data-remove-item title="Remove">×</button>
                                </div>
                            @endforeach
                        </div>
                        <template data-item-template="testimonials">
                            <div class="page-item-grid page-item-grid--links">
                                <textarea name="content[testimonials][__ITEM_INDEX__][quote]" rows="2" placeholder="Quote"></textarea>
                                <input name="content[testimonials][__ITEM_INDEX__][name]" value="" placeholder="Author name">
                                <input name="content[testimonials][__ITEM_INDEX__][company]" value="" placeholder="Company">
                                <input name="content[testimonials][__ITEM_INDEX__][role]" value="" placeholder="Role (optional)">
                                <button type="button" class="repeater-remove-btn" data-remove-item title="Remove">×</button>
                            </div>
                        </template>
                        <button type="button" class="repeater-add-btn" data-add-item="testimonials">+ Add testimonial</button>
                    </div>
                </section>
            </div>

            <div class="portal-form-actions portal-form-actions--sticky">
                <a class="portal-secondary-button" href="{{ route('admin.landing.edit') }}">Landing page</a>
                <button class="portal-primary-button" type="submit">Save website settings</button>
            </div>
        </form>
    </div>
@endsection
