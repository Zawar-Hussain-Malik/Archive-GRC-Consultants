@csrf

<section class="portal-panel">
    <div class="portal-panel__heading">
        <div>
            <h2>Framework details</h2>
            <p>Core information about this compliance framework.</p>
        </div>
    </div>
    <div class="portal-form-grid">
        <label class="is-wide">
            <span>Title</span>
            <input name="title" value="{{ old('title', $framework->title) }}" required>
        </label>

        <label>
            <span>Slug</span>
            <input name="slug" value="{{ old('slug', $framework->slug) }}" placeholder="auto-generated from title if blank">
        </label>

        <label>
            <span>Short label</span>
            <input name="short_title" value="{{ old('short_title', $framework->short_title) }}" placeholder="ISO/IEC 27001">
        </label>

        <label>
            <span>Meta / badge</span>
            <input name="meta" value="{{ old('meta', $framework->meta) }}">
        </label>

        <label class="is-wide">
            <span>Description</span>
            <textarea name="description" rows="3">{{ old('description', $framework->description) }}</textarea>
        </label>

        <label class="is-wide">
            <span>Purpose</span>
            <textarea name="purpose" rows="3">{{ old('purpose', $framework->purpose) }}</textarea>
        </label>

        <label>
            <span>Category label</span>
            <input name="category_label" value="{{ old('category_label', $framework->category_label) }}" placeholder="Information Security">
        </label>

        <label>
            <span>Category keys</span>
            <textarea name="categories" rows="3" placeholder="One per line">{{ old('categories', is_array($framework->categories) ? implode("\n", $framework->categories) : $framework->categories) }}</textarea>
        </label>

        <label class="is-wide">
            <span>Outputs</span>
            <textarea name="outputs" rows="5" placeholder="One per line">{{ old('outputs', is_array($framework->outputs) ? implode("\n", $framework->outputs) : $framework->outputs) }}</textarea>
            <small class="portal-form-hint">Enter one output per line</small>
        </label>

        <label>
            <span>Display order</span>
            <input type="number" name="order" value="{{ old('order', $framework->order) }}" min="0">
        </label>

        <label class="portal-checkbox-label">
            <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $framework->is_published))>
            <span>Published</span>
        </label>
    </div>
</section>

<section class="portal-panel">
    <div class="portal-panel__heading">
        <div><h2>Applicable services</h2><p>These links feed the homepage, framework explorer and service relationships.</p></div>
    </div>
    <div class="portal-form-grid">
        @foreach ($services as $service)
            <label class="portal-checkbox-label">
                <input type="checkbox" name="service_ids[]" value="{{ $service->id }}" @checked(in_array($service->id, old('service_ids', $framework->services->pluck('id')->all() ?? [])))>
                <span>{{ $service->title }}</span>
            </label>
        @endforeach
    </div>
</section>
