<div class="delivery-inline-grid">
    <label class="is-wide"><span>Deliverable</span><input name="title" value="{{ old('title', $deliverable->title) }}" required placeholder="e.g. Risk Management Policy"></label>
    <label><span>Category</span><select name="category" required>@foreach($deliverableCategories as $value => $label)<option value="{{ $value }}" @selected(old('category', $deliverable->category ?: 'policy') === $value)>{{ $label }}</option>@endforeach</select></label>
    <label><span>Status</span><select name="status" required>@foreach($deliverableStatuses as $value => $label)<option value="{{ $value }}" @selected(old('status', $deliverable->status ?: 'planned') === $value)>{{ $label }}</option>@endforeach</select></label>
    <label><span>Document owner</span><input name="owner" value="{{ old('owner', $deliverable->owner) }}" placeholder="Responsible consultant or client owner"></label>
    <label><span>Due date</span><input type="date" name="due_at" value="{{ old('due_at', $deliverable->due_at?->format('Y-m-d')) }}"></label>
    <label><span>Order</span><input type="number" name="sort_order" min="0" max="999" value="{{ old('sort_order', $deliverable->sort_order ?? 0) }}"></label>
    <label class="portal-checkbox"><input type="checkbox" name="client_visible" value="1" @checked(old('client_visible', $deliverable->exists ? $deliverable->client_visible : true))><span>Visible to client</span></label>
    <label class="is-wide"><span>Description</span><textarea name="description" rows="3">{{ old('description', $deliverable->description) }}</textarea></label>
</div>
