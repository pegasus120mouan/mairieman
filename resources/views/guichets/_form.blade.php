@php
  $counter = $counter ?? null;
  $selectedPrestations = collect(old('prestation_ids', $counter?->prestations?->pluck('id')->all() ?? []))->map(fn ($id) => (int) $id);
@endphp

<div class="mb-3">
  <label class="form-label" for="service_id">Service</label>
  <select id="service_id" name="service_id" class="form-select @error('service_id') is-invalid @enderror" required>
    <option value="">Choisir un service</option>
    @foreach($services as $service)
      <option value="{{ $service->id }}" @selected((int) old('service_id', $counter?->service_id) === (int) $service->id)>
        {{ $service->name }} ({{ $service->code }})
      </option>
    @endforeach
  </select>
  @error('service_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
  <label class="form-label">Prestations appelées</label>
  <div class="border rounded p-3" id="prestation-choices">
    @forelse($prestations as $prestation)
      <div class="form-check prestation-choice" data-service-id="{{ $prestation->service_id }}">
        <input
          class="form-check-input"
          type="checkbox"
          name="prestation_ids[]"
          id="prestation_{{ $prestation->id }}_{{ $counter?->id ?? 'new' }}"
          value="{{ $prestation->id }}"
          @checked($selectedPrestations->contains((int) $prestation->id))
        />
        <label class="form-check-label" for="prestation_{{ $prestation->id }}_{{ $counter?->id ?? 'new' }}">{{ $prestation->name }}</label>
      </div>
    @empty
      <p class="mb-0 text-body-secondary">Aucune prestation disponible.</p>
    @endforelse
  </div>
  @error('prestation_ids')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
  @error('prestation_ids.*')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
  <div class="form-text">Cochez les prestations de ce guichet. Sans sélection, il appelle toutes les prestations du service.</div>
</div>
<script>
  (function () {
    var form = document.currentScript.previousElementSibling;
    while (form && form.tagName !== 'FORM') {
      form = form.parentElement;
    }
    if (!form) return;
    var serviceSelect = form.querySelector('[name="service_id"]');
    if (!serviceSelect) return;

    function refreshPrestations() {
      var serviceId = serviceSelect.value;
      form.querySelectorAll('.prestation-choice').forEach(function (choice) {
        var visible = serviceId !== '' && choice.dataset.serviceId === serviceId;
        choice.style.display = visible ? '' : 'none';
        if (!visible) {
          var input = choice.querySelector('input');
          if (input) input.checked = false;
        }
      });
    }

    serviceSelect.addEventListener('change', refreshPrestations);
    refreshPrestations();
  })();
</script>

<div class="row">
  <div class="col-md-8 mb-3">
    <label class="form-label" for="name">Nom du guichet</label>
    <input type="text" id="name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $counter?->name) }}" maxlength="150" required />
    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
  <div class="col-md-4 mb-3">
    <label class="form-label" for="code">Code</label>
    <input type="text" id="code" name="code" class="form-control @error('code') is-invalid @enderror" value="{{ old('code', $counter?->code) }}" maxlength="20" required />
    @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
</div>

<div class="mb-3">
  <label class="form-label" for="user_id">Agent affecté</label>
  <select id="user_id" name="user_id" class="form-select @error('user_id') is-invalid @enderror">
    <option value="">Non affecté</option>
    @foreach($agents as $agent)
      <option value="{{ $agent->id }}" @selected((int) old('user_id', $counter?->user_id) === (int) $agent->id)>
        {{ $agent->full_name }} ({{ $agent->login }})
      </option>
    @endforeach
  </select>
  @error('user_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
  <div class="form-text">Un agent ne peut être affecté qu'à un seul guichet.</div>
</div>

<div class="row">
  <div class="col-md-4 mb-3">
    <label class="form-label" for="sort_order">Ordre d'affichage</label>
    <input type="number" id="sort_order" name="sort_order" class="form-control @error('sort_order') is-invalid @enderror" value="{{ old('sort_order', $counter?->sort_order ?? 0) }}" min="0" required />
    @error('sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
  <div class="col-md-4 mb-3 d-flex align-items-end">
    <div class="form-check mb-2">
      <input type="hidden" name="is_active" value="0" />
      <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" @checked(filter_var(old('is_active', $counter?->is_active ?? true), FILTER_VALIDATE_BOOLEAN)) />
      <label class="form-check-label" for="is_active">Guichet actif</label>
    </div>
  </div>
  <div class="col-md-4 mb-3 d-flex align-items-end">
    <div class="form-check mb-2">
      <input type="hidden" name="is_open" value="0" />
      <input class="form-check-input" type="checkbox" id="is_open" name="is_open" value="1" @checked(filter_var(old('is_open', $counter?->is_open ?? false), FILTER_VALIDATE_BOOLEAN)) />
      <label class="form-check-label" for="is_open">Guichet ouvert</label>
    </div>
  </div>
</div>
