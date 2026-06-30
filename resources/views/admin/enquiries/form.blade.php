@csrf
<div class="portal-form-grid">
    <label>
        <span>Contact name</span>
        <input name="name" value="{{ old('name', $enquiry->name ?? '') }}" required>
    </label>
    <label>
        <span>Company</span>
        <input name="company" value="{{ old('company', $enquiry->company ?? '') }}">
    </label>
    <label>
        <span>Email address</span>
        <input type="email" name="email" value="{{ old('email', $enquiry->email ?? '') }}" required>
    </label>
    <label>
        <span>Phone</span>
        <input name="phone" value="{{ old('phone', $enquiry->phone ?? '') }}">
    </label>
    <label>
        <span>Service</span>
        <input name="service" value="{{ old('service', $enquiry->service ?? 'ISO 9001') }}">
    </label>
    <label>
        <span>Source</span>
        <input name="source" value="{{ old('source', $enquiry->source ?? 'Portal') }}">
    </label>
    <label>
        <span>Status</span>
        <select name="status">
            @foreach ($statuses as $value => $label)
                <option value="{{ $value }}" @selected(old('status', $enquiry->status ?? 'new') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <label>
        <span>Priority</span>
        <select name="priority">
            @foreach ($priorities as $priority)
                <option value="{{ $priority }}" @selected(old('priority', $enquiry->priority ?? 'medium') === $priority)>{{ ucfirst($priority) }}</option>
            @endforeach
        </select>
    </label>
    <label>
        <span>Assigned to</span>
        <input name="assignee" value="{{ old('assignee', $enquiry->assignee ?? auth()->user()->name) }}">
    </label>
    <label>
        <span>Next action</span>
        <input type="date" name="next_action_at" value="{{ old('next_action_at', optional($enquiry->next_action_at ?? null)->format('Y-m-d')) }}">
    </label>
    <label class="is-wide">
        <span>Tags</span>
        <input name="tags" value="{{ old('tags', implode(', ', $enquiry->tags ?? [])) }}" placeholder="ISO 9001, Tender">
    </label>
    <label class="is-wide">
        <span>Message</span>
        <textarea name="message" rows="5" required>{{ old('message', $enquiry->message ?? '') }}</textarea>
    </label>
</div>
