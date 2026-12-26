@php($package = $package ?? null)

<div class="form-group">
    <label for="credits">{{ __('Credits') }}</label>
    <input type="number" min="1" name="credits" id="credits" class="form-control" required
           value="{{ old('credits', $package->credits ?? '') }}">
</div>

<div class="form-group">
    <label for="price_cents">{{ __('Price (cents)') }}</label>
    <input type="number" min="0" name="price_cents" id="price_cents" class="form-control" required
           value="{{ old('price_cents', $package->price_cents ?? '') }}">
    <small class="form-text text-muted">{{ __('Example: 5000 = €50,00') }}</small>
</div>

<div class="form-group">
    <label for="sort_order">{{ __('Sort order') }}</label>
    <input type="number" min="0" name="sort_order" id="sort_order" class="form-control"
           value="{{ old('sort_order', $package->sort_order ?? 0) }}">
</div>

<div class="form-group form-check">
    <input type="checkbox" name="is_active" id="is_active" class="form-check-input" value="1"
           @checked(old('is_active', $package->is_active ?? true))>
    <label class="form-check-label" for="is_active">{{ __('Active') }}</label>
</div>
