@php
    $details = $group ?? null;
    $detailsErrors = $errors->getBag('groupDetails');
    $value = fn ($field) => $detailsErrors->any() ? old($field, $details?->{$field}) : $details?->{$field};
    $dateLocked = $hasCompletedDraw ?? false;
@endphp

<div class="as-form-grid">
    <div class="as-field as-field-wide">
        <label for="group-name">Nome do grupo</label>
        <input id="group-name" name="name" value="{{ $value('name') }}" maxlength="255" required
               @if ($details) data-original-value="{{ $details->name }}" @endif
               @error('name', 'groupDetails') aria-invalid="true" aria-describedby="group-name-error" @enderror>
        @error('name', 'groupDetails') <p id="group-name-error" class="as-field-error">{{ $message }}</p> @enderror
    </div>
    <div class="as-field as-field-wide">
        <label for="group-description">Descrição <span>Opcional</span></label>
        <textarea id="group-description" name="description" rows="2"
                  @if ($details) data-original-value="{{ $details->description }}" @endif>{{ $value('description') }}</textarea>
    </div>
    <fieldset class="as-field-wide as-budget">
        <legend>Orçamento do presente</legend>
        <div class="as-form-grid">
            @foreach (['budget_min' => 'Valor mínimo', 'budget_max' => 'Valor máximo'] as $field => $label)
                <div class="as-field">
                    <label for="group-{{ $field }}">{{ $label }} <span>Opcional</span></label>
                    <input id="group-{{ $field }}" name="{{ $field }}" value="{{ $value($field) }}"
                           inputmode="decimal" placeholder="R$ 0,00" data-brl
                           @if ($details) data-original-value="{{ $details->{$field} }}" @endif
                           @error($field, 'groupDetails') aria-invalid="true" aria-describedby="group-{{ $field }}-error" @enderror>
                    @error($field, 'groupDetails') <p id="group-{{ $field }}-error" class="as-field-error">{{ $message }}</p> @enderror
                </div>
            @endforeach
        </div>
    </fieldset>
    <div class="as-field">
        <label for="group-event-date">Data do evento</label>
        <input id="group-event-date" type="date" name="event_date" value="{{ $value('event_date') }}" @disabled($dateLocked)
               @if ($details) data-original-value="{{ $details->event_date }}" @endif
               @error('event_date', 'groupDetails') aria-invalid="true" aria-describedby="group-event-date-error" @enderror>
        @if ($dateLocked) <p class="as-field-help">Data bloqueada enquanto o sorteio estiver ativo.</p> @endif
        @error('event_date', 'groupDetails') <p id="group-event-date-error" class="as-field-error">{{ $message }}</p> @enderror
    </div>
    <div class="as-field">
        <label for="group-event-location">Local do evento</label>
        <input id="group-event-location" name="event_location" value="{{ $value('event_location') }}" maxlength="255"
               @if ($details) data-original-value="{{ $details->event_location }}" @endif
               @error('event_location', 'groupDetails') aria-invalid="true" aria-describedby="group-event-location-error" @enderror>
        @error('event_location', 'groupDetails') <p id="group-event-location-error" class="as-field-error">{{ $message }}</p> @enderror
    </div>
</div>
