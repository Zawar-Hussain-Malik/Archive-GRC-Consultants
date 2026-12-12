@csrf
<input type="hidden" name="version" value="{{ $document->version }}">
<input type="hidden" name="revision_id" value="{{ $revision->id }}">
<input type="hidden" name="content_hash" value="{{ $revision->content_hash }}">
