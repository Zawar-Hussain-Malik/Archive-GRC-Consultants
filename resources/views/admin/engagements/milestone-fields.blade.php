<div class="delivery-inline-grid">
    <label class="is-wide"><span>Milestone</span><input name="title" value="{{ old('title', $milestone->title) }}" required placeholder="e.g. Draft management system reviewed"></label>
    <label><span>Status</span><select name="status" required>@foreach($milestoneStatuses as $value => $label)<option value="{{ $value }}" @selected(old('status', $milestone->status ?: 'not_started') === $value)>{{ $label }}</option>@endforeach</select></label>
    <label><span>Due date</span><input type="date" name="due_at" value="{{ old('due_at', $milestone->due_at?->format('Y-m-d')) }}"></label>
    <label><span>Order</span><input type="number" name="sort_order" min="0" max="999" value="{{ old('sort_order', $milestone->sort_order ?? 0) }}"></label>
    <label class="portal-checkbox"><input type="checkbox" name="client_visible" value="1" @checked(old('client_visible', $milestone->exists ? $milestone->client_visible : true))><span>Visible to client</span></label>
    <label class="is-wide"><span>Description</span><textarea name="description" rows="3">{{ old('description', $milestone->description) }}</textarea></label>
</div>
