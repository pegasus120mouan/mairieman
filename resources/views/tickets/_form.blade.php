@php
  $ticket = $ticket ?? null;
@endphp

@if ($ticket)
  <div class="mb-3">
    <label class="form-label">Numéro</label>
    <input type="text" class="form-control" value="{{ $ticket->number }}" disabled />
  </div>
  <div class="row">
    <div class="col-md-6 mb-3">
      <label class="form-label">Service</label>
      <input type="text" class="form-control" value="{{ $ticket->service?->name }}" disabled />
    </div>
    <div class="col-md-6 mb-3">
      <label class="form-label">Prestation</label>
      <input type="text" class="form-control" value="{{ $ticket->prestation?->name }}" disabled />
    </div>
  </div>
  <div class="mb-3">
    <label class="form-label" for="status">Statut</label>
    <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required>
      @foreach(\App\Models\Ticket::STATUSES as $status)
        <option value="{{ $status }}" @selected(old('status', $ticket->status) === $status)>
          {{ (new \App\Models\Ticket(['status' => $status]))->status_label }}
        </option>
      @endforeach
    </select>
    @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
@else
  <div class="mb-3">
    <label class="form-label" for="service_id">Service sélectionné</label>
    <select id="service_id" name="service_id" class="form-select @error('service_id') is-invalid @enderror" data-ticket-service required>
      <option value="">Choisir un service</option>
      @foreach($services as $service)
        <option value="{{ $service->id }}" @selected((int) old('service_id') === (int) $service->id)>
          {{ $service->name }} ({{ $service->prefix }})
        </option>
      @endforeach
    </select>
    @error('service_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
  <div class="mb-3">
    <label class="form-label" for="prestation_id">Prestation demandée</label>
    <select id="prestation_id" name="prestation_id" class="form-select @error('prestation_id') is-invalid @enderror" data-ticket-prestation required>
      <option value="">Choisir une prestation</option>
      @foreach($prestations as $prestation)
        <option value="{{ $prestation->id }}" data-service-id="{{ $prestation->service_id }}" @selected((int) old('prestation_id') === (int) $prestation->id)>
          {{ $prestation->name }} ({{ $prestation->code }})
        </option>
      @endforeach
    </select>
    @error('prestation_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
@endif

<div class="row">
  <div class="col-md-6 mb-3">
    <label class="form-label" for="counter_id">Guichet affecté</label>
    <select id="counter_id" name="counter_id" class="form-select @error('counter_id') is-invalid @enderror">
      <option value="">Attribution automatique</option>
      @foreach(($counters ?? []) as $counter)
        <option value="{{ $counter->id }}" @selected((int) old('counter_id', $ticket?->counter_id) === (int) $counter->id)>
          {{ $counter->name }} ({{ $counter->code }})
        </option>
      @endforeach
    </select>
    @error('counter_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
  <div class="col-md-6 mb-3 d-flex align-items-end">
    <div class="form-check mb-2">
      <input type="hidden" name="priority" value="0" />
      <input class="form-check-input" type="checkbox" id="priority" name="priority" value="1" @checked(filter_var(old('priority', $ticket?->priority ?? false), FILTER_VALIDATE_BOOLEAN)) />
      <label class="form-check-label" for="priority">Ticket prioritaire</label>
    </div>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    var serviceSelect = document.querySelector('[data-ticket-service]');
    var prestationSelect = document.querySelector('[data-ticket-prestation]');
    if (!serviceSelect || !prestationSelect) {
      return;
    }

    function filterPrestations() {
      var serviceId = serviceSelect.value;
      Array.prototype.forEach.call(prestationSelect.options, function (option) {
        if (!option.value) {
          option.hidden = false;
          return;
        }
        option.hidden = serviceId !== '' && option.getAttribute('data-service-id') !== serviceId;
      });
      var selected = prestationSelect.options[prestationSelect.selectedIndex];
      if (selected && selected.hidden) {
        prestationSelect.value = '';
      }
    }

    serviceSelect.addEventListener('change', filterPrestations);
    filterPrestations();
  });
</script>
