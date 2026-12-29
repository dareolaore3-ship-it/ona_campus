@php($p = $post ?? null)
<div class="grid gap-4 sm:grid-cols-[12rem_1fr]">
    <div><label class="form-label" for="p-type">Section</label><select id="p-type" name="type" class="form-input">@foreach(\App\Models\Post::TYPES as $k => $v)<option value="{{ $k }}" @selected(old('type', $p->type ?? 'news') === $k)>{{ $v }}</option>@endforeach</select></div>
    <div><label class="form-label" for="p-title">Headline</label><input id="p-title" name="title" class="form-input" required maxlength="200" value="{{ old('title', $p->title ?? '') }}"></div>
</div>
<div><label class="form-label" for="p-ex">Summary <span class="font-normal text-ink-muted">(shown in lists)</span></label><input id="p-ex" name="excerpt" class="form-input" maxlength="300" value="{{ old('excerpt', $p->excerpt ?? '') }}"></div>
<div><label class="form-label" for="p-body">Story</label><textarea id="p-body" name="body" rows="8" class="form-input" required>{{ old('body', $p->body ?? '') }}</textarea><p class="form-help">Plain text; blank lines start new paragraphs.</p></div>
<div class="grid gap-4 sm:grid-cols-2">
    <div><label class="form-label" for="p-img">Photo</label><input id="p-img" type="file" name="image" accept="image/*" class="form-input !py-1.5">@error('image')<p class="form-error">{{ $message }}</p>@enderror</div>
    <div><label class="form-label" for="p-cred">Photo credit</label><input id="p-cred" name="image_credit" class="form-input" value="{{ old('image_credit', $p->image_credit ?? '') }}" placeholder="Photographer and licence"></div>
</div>
<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="publish" value="1" class="form-check" @checked(old('publish', $p ? $p->published_at !== null : true))> Publish on the public site</label>
