@csrf
<div class="portal-form-grid">
    <label>
        <span>Framework</span>
        <select name="framework">
            <option value="">Not specified</option>
            @foreach ($frameworkOptions as $framework)
                <option value="{{ $framework }}" @selected(old('framework', $engagement->framework) === $framework)>{{ $framework }}</option>
            @endforeach
        </select>
    </label>
    <label>
        <span>Service</span>
        <select name="service">
            <option value="">Not specified</option>
            @foreach ($serviceOptions as $service)
                <option value="{{ $service }}" @selected(old('service', $engagement->service) === $service)>{{ $service }}</option>
            @endforeach
        </select>
    </label>
    <label>
        <span>Status</span>
        <select name="status">
            @foreach ($statuses as $value => $label)
                <option value="{{ $value }}" @selected(old('status', $engagement->status) === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <label>
        <span>Progress percentage</span>
        <input type="number" name="progress_percentage" min="0" max="100" value="{{ old('progress_percentage', $engagement->progress_percentage) }}" required>
    </label>
    <label>
        <span>Started at</span>
        <input type="date" name="started_at" value="{{ old('started_at', optional($engagement->started_at)->format('Y-m-d')) }}">
    </label>
    <label>
        <span>Completed at</span>
        <input type="date" name="completed_at" value="{{ old('completed_at', optional($engagement->completed_at)->format('Y-m-d')) }}">
    </label>
    <label class="is-wide">
        <span>Notes</span>
        <textarea name="notes" rows="6">{{ old('notes', $engagement->notes) }}</textarea>
    </label>
</div>
