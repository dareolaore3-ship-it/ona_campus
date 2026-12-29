<div class="space-y-5">
    <div><label for="title" class="form-label">Title</label><input type="text" name="title" id="title" value="{{ old('title', $discussion->title ?? '') }}" class="form-input" placeholder="Ask a clear question or name the topic" required maxlength="255">@error('title')<p class="form-error">{{ $message }}</p>@enderror</div>
    <div class="field-grid">
        <div><label for="category" class="form-label">Category</label><select name="category" id="category" class="form-input" required>@foreach($categories as $cat)<option value="{{ $cat }}" @selected(old('category', $discussion->category ?? 'general') == $cat)>{{ ucfirst($cat) }}</option>@endforeach</select>@error('category')<p class="form-error">{{ $message }}</p>@enderror</div>
        <div><label for="tags" class="form-label">Tags <span class="font-normal text-ink-muted">(optional, comma separated)</span></label><input type="text" name="tags" id="tags" value="{{ old('tags', isset($discussion) ? (is_array($discussion->tags) ? implode(', ', $discussion->tags) : $discussion->tags) : '') }}" class="form-input" placeholder="exams, hostel, CSC 201"></div>
    </div>
    <div><label for="content" class="form-label">Details</label><textarea name="content" id="content" rows="9" class="form-input" required>{{ old('content', $discussion->content ?? '') }}</textarea>@error('content')<p class="form-error">{{ $message }}</p>@enderror<p class="form-help">Everyone at your institution who can open Community can read this. Do not post phone numbers, matric numbers or results.</p></div>
</div>
