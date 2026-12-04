@php
    $craft = is_scalar($row['craftsman_id'] ?? null) ? $row['craftsman_id'] : '';
    $previous = $schedule->firstWhere('craftsman_id', $craft);
@endphp
<div class="form-grid entry" data-assignment>
<label>Craftsman<select name="assignments[{{ $index }}][craftsman_id]" data-field="craftsman_id" data-craft required>
<option value="">Select craftsman</option>
@if($previous && !$people->get('craftsman', collect())->contains('id', $craft))
<option value="{{ $craft }}" selected>{{ $previous->craftsman }} (disabled)</option>
@endif
@foreach($people->get('craftsman',[]) as $person)
<option value="{{ $person->id }}" @selected($craft == $person->id)>{{ $person->name }}</option>
@endforeach
</select></label>
<label>Work date<input type="date" name="assignments[{{ $index }}][production_date]" data-field="production_date" data-date value="{{ is_scalar($row['production_date'] ?? null) ? $row['production_date'] : '' }}" required></label>
<label>Planned hours<input type="number" name="assignments[{{ $index }}][hours]" data-field="hours" min="1" max="24" value="{{ is_scalar($row['hours'] ?? null) ? $row['hours'] : '' }}" required></label>
<div><button class="button secondary" type="button" data-remove>Remove</button></div>
<output aria-live="polite"></output></div>
