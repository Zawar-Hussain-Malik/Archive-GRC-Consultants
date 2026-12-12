<div class="portal-form-grid client-contact-fields">
    <label><span>Name</span><input name="name" value="{{ old('name', $contact->name) }}" required></label>
    <label><span>Job title</span><input name="title" value="{{ old('title', $contact->title) }}"></label>
    <label><span>Department</span><input name="department" value="{{ old('department', $contact->department) }}"></label>
    <label><span>Email</span><input type="email" name="email" value="{{ old('email', $contact->email) }}"></label>
    <label><span>Phone</span><input name="phone" value="{{ old('phone', $contact->phone) }}"></label>
    <label class="portal-checkbox"><input type="checkbox" name="is_primary" value="1" @checked(old('is_primary', $contact->is_primary))><span>Primary contact</span></label>
    <label class="is-wide"><span>Contact notes</span><textarea name="notes" rows="2">{{ old('notes', $contact->notes) }}</textarea></label>
</div>
