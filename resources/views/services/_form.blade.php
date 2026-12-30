@php
  $service = $service ?? null;
@endphp

<div class="mb-3">
  <label class="form-label" for="direction_id">Direction parente</label>
  <select id="direction_id" name="direction_id" class="form-select @error('direction_id') is-invalid @enderror" required>
    <option value="">Choisir une direction</option>
    @foreach($directions as $direction)
      <option value="{{ $direction->id }}" @selected((int) old('direction_id', $service?->direction_id) === (int) $direction->id)>
        {{ $direction->name }} ({{ $direction->code }})
      </option>
    @endforeach
  </select>
  @error('direction_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="row">
  <div class="col-md-6 mb-3">
    <label class="form-label" for="name">Nom du service</label>
    <input type="text" id="name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $service?->name) }}" maxlength="150" required />
    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
  <div class="col-md-3 mb-3">
    <label class="form-label" for="code">Code du service</label>
    <input type="text" id="code" name="code" class="form-control @error('code') is-invalid @enderror" value="{{ old('code', $service?->code) }}" maxlength="20" required />
    @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
  <div class="col-md-3 mb-3">
    <label class="form-label" for="prefix">Préfixe ticket</label>
    <input type="text" id="prefix" name="prefix" class="form-control @error('prefix') is-invalid @enderror" value="{{ old('prefix', $service?->prefix) }}" maxlength="10" required />
    @error('prefix')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
</div>

<div class="mb-3">
  <label class="form-label" for="description">Description</label>
  <textarea id="description" name="description" class="form-control @error('description') is-invalid @enderror" rows="3">{{ old('description', $service?->description) }}</textarea>
  @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="row">
  <div class="col-md-6 mb-3">
    <label class="form-label" for="sort_order">Ordre d'affichage</label>
    <input type="number" id="sort_order" name="sort_order" class="form-control @error('sort_order') is-invalid @enderror" value="{{ old('sort_order', $service?->sort_order ?? 0) }}" min="0" required />
    @error('sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
  <div class="col-md-6 mb-3 d-flex align-items-end">
    <div class="form-check mb-2">
      <input type="hidden" name="is_active" value="0" />
      <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" @checked(filter_var(old('is_active', $service?->is_active ?? true), FILTER_VALIDATE_BOOLEAN)) />
      <label class="form-check-label" for="is_active">Service actif</label>
    </div>
  </div>
</div>
