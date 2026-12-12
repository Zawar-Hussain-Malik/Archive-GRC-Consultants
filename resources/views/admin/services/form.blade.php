@csrf

<section class="portal-panel">
    <div class="portal-panel__heading">
        <div><h2>Canonical service record</h2><p>Changes here are reused everywhere this service appears.</p></div>
    </div>
    <div class="portal-form-grid">
        <label class="is-wide"><span>Title</span><input name="title" value="{{ old('title', $service->title) }}" required></label>
        <label><span>Slug</span><input name="slug" value="{{ old('slug', $service->slug) }}" placeholder="generated from title"></label>
        <label><span>Short label</span><input name="short_title" value="{{ old('short_title', $service->short_title) }}"></label>
        <label class="is-wide"><span>Client situation</span><input name="sentence" value="{{ old('sentence', $service->sentence) }}" placeholder="We are not sure where we stand"></label>
        <label class="is-wide"><span>Context label</span><input name="meta" value="{{ old('meta', $service->meta) }}" placeholder="When the current state is unclear"></label>
        <label class="is-wide"><span>Description</span><textarea name="description" rows="4">{{ old('description', $service->description) }}</textarea></label>
        <label class="is-wide"><span>Outputs</span><textarea name="outputs" rows="6" placeholder="One per line">{{ old('outputs', is_array($service->outputs) ? implode("\n", $service->outputs) : $service->outputs) }}</textarea></label>
        <label><span>Display order</span><input type="number" name="order" value="{{ old('order', $service->order) }}" min="0"></label>
        <label class="portal-checkbox-label"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $service->is_published))><span>Published</span></label>
    </div>
</section>

<section class="portal-panel">
    <div class="portal-panel__heading"><div><h2>Applicable frameworks</h2><p>This relationship drives framework pages and coverage diagrams.</p></div></div>
    <div class="portal-form-grid">
        @foreach ($frameworks as $framework)
            <label class="portal-checkbox-label">
                <input type="checkbox" name="framework_ids[]" value="{{ $framework->id }}" @checked(in_array($framework->id, old('framework_ids', $service->frameworks->pluck('id')->all() ?? [])))>
                <span>{{ $framework->title }}</span>
            </label>
        @endforeach
    </div>
</section>
