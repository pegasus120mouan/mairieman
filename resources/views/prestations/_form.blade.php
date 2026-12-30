@php
  $prestation = $prestation ?? null;
@endphp

<div class="mb-3">
  <label class="form-label" for="service_id">Service parent</label>
  <select id="service_id" name="service_id" class="form-select @error('service_id') is-invalid @enderror" required>
    <option value="">Choisir un service</option>
    @foreach($services as $service)
      <option value="{{ $service->id }}" @selected((int) old('service_id', $prestation?->service_id) === (int) $service->id)>
        {{ $service->name }} ({{ $service->code }})@if($service->direction) — {{ $service->direction->name }}@endif
      </option>
    @endforeach
  </select>
  @error('service_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="row">
  <div class="col-md-8 mb-3">
    <label class="form-label" for="name">Nom de la prestation</label>
    <input type="text" id="name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $prestation?->name) }}" maxlength="200" required />
    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
  <div class="col-md-4 mb-3">
    <label class="form-label" for="code">Code prestation</label>
    <input type="text" id="code" name="code" class="form-control @error('code') is-invalid @enderror" value="{{ old('code', $prestation?->code) }}" maxlength="30" required />
    @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
</div>

<div class="mb-3">
  <label class="form-label" for="description">Description</label>
  <textarea id="description" name="description" class="form-control @error('description') is-invalid @enderror" rows="3">{{ old('description', $prestation?->description) }}</textarea>
  @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="row">
  <div class="col-md-4 mb-3">
    <label class="form-label" for="estimated_duration">Durée estimée (minutes)</label>
    <input type="number" id="estimated_duration" name="estimated_duration" class="form-control @error('estimated_duration') is-invalid @enderror" value="{{ old('estimated_duration', $prestation?->estimated_duration ?? 15) }}" min="1" required />
    @error('estimated_duration')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
  <div class="col-md-4 mb-3">
    <label class="form-label" for="sort_order">Ordre d'affichage</label>
    <input type="number" id="sort_order" name="sort_order" class="form-control @error('sort_order') is-invalid @enderror" value="{{ old('sort_order', $prestation?->sort_order ?? 0) }}" min="0" required />
    @error('sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
  <div class="col-md-4 mb-3 d-flex align-items-end">
    <div class="form-check mb-2">
      <input type="hidden" name="is_active" value="0" />
      <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" @checked(filter_var(old('is_active', $prestation?->is_active ?? true), FILTER_VALIDATE_BOOLEAN)) />
      <label class="form-check-label" for="is_active">Prestation active</label>
    </div>
  </div>
</div>
