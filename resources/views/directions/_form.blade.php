@php
  $direction = $direction ?? null;
@endphp

<div class="row">
  <div class="col-md-8 mb-3">
    <label class="form-label" for="name">Nom de la direction</label>
    <input type="text" id="name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $direction?->name) }}" maxlength="150" required />
    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
  <div class="col-md-4 mb-3">
    <label class="form-label" for="code">Code</label>
    <input type="text" id="code" name="code" class="form-control @error('code') is-invalid @enderror" value="{{ old('code', $direction?->code) }}" maxlength="20" required />
    @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
</div>

<div class="mb-3">
  <label class="form-label" for="description">Description</label>
  <textarea id="description" name="description" class="form-control @error('description') is-invalid @enderror" rows="3">{{ old('description', $direction?->description) }}</textarea>
  @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="row">
  <div class="col-md-6 mb-3">
    <label class="form-label" for="sort_order">Ordre d'affichage</label>
    <input type="number" id="sort_order" name="sort_order" class="form-control @error('sort_order') is-invalid @enderror" value="{{ old('sort_order', $direction?->sort_order ?? 0) }}" min="0" required />
    @error('sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
  <div class="col-md-6 mb-3 d-flex align-items-end">
    <div class="form-check mb-2">
      <input type="hidden" name="is_active" value="0" />
      <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" @checked(filter_var(old('is_active', $direction?->is_active ?? true), FILTER_VALIDATE_BOOLEAN)) />
      <label class="form-check-label" for="is_active">Direction active</label>
    </div>
  </div>
</div>
