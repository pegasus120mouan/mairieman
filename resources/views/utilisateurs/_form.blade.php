@php
  $utilisateur = $utilisateur ?? null;
@endphp

<div class="row">
  <div class="col-md-6 mb-3">
    <label class="form-label" for="name">Nom</label>
    <input type="text" id="name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $utilisateur?->name) }}" required />
    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
  <div class="col-md-6 mb-3">
    <label class="form-label" for="prenom">Prénom</label>
    <input type="text" id="prenom" name="prenom" class="form-control @error('prenom') is-invalid @enderror" value="{{ old('prenom', $utilisateur?->prenom) }}" />
    @error('prenom')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
</div>

<div class="row">
  <div class="col-md-6 mb-3">
    <label class="form-label" for="login">Login</label>
    <input type="text" id="login" name="login" class="form-control @error('login') is-invalid @enderror" value="{{ old('login', $utilisateur?->login) }}" required />
    @error('login')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
  <div class="col-md-6 mb-3">
    <label class="form-label" for="email">Email</label>
    <input type="email" id="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $utilisateur?->email) }}" />
    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
</div>

<div class="row">
  <div class="col-md-6 mb-3">
    <label class="form-label" for="contact">Contact</label>
    <input type="text" id="contact" name="contact" class="form-control @error('contact') is-invalid @enderror" value="{{ old('contact', $utilisateur?->contact) }}" />
    @error('contact')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
  <div class="col-md-6 mb-3">
    <label class="form-label" for="matricule">Matricule</label>
    <input type="text" id="matricule" name="matricule" class="form-control @error('matricule') is-invalid @enderror" value="{{ old('matricule', $utilisateur?->matricule) }}" />
    @error('matricule')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
</div>

<div class="row">
  <div class="col-md-6 mb-3">
    <label class="form-label" for="role">Rôle</label>
    <select id="role" name="role" class="form-select @error('role') is-invalid @enderror" required>
      @foreach($roles as $value => $label)
        <option value="{{ $value }}" @selected(old('role', $utilisateur?->role ?? ($defaultRole ?? 'agent')) === $value)>{{ $label }}</option>
      @endforeach
    </select>
    @error('role')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
  <div class="col-md-6 mb-3">
    <label class="form-label" for="avatar">Avatar</label>
    <input type="file" id="avatar" name="avatar" class="form-control @error('avatar') is-invalid @enderror" accept="image/*" />
    @error('avatar')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
</div>

<div class="row">
  <div class="col-md-6 mb-3">
    <label class="form-label" for="password">Mot de passe{{ $utilisateur ? ' (laisser vide pour conserver)' : '' }}</label>
    <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" {{ $utilisateur ? '' : 'required' }} />
    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
  <div class="col-md-6 mb-3">
    <label class="form-label" for="password_confirmation">Confirmer le mot de passe</label>
    <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" {{ $utilisateur ? '' : 'required' }} />
  </div>
</div>
