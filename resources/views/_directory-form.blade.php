@php($value = fn ($key, $default = '') => ((string)old('_record','-') === (string)($row->id ?? '')) ? old($key,$row->$key ?? $default) : ($row->$key ?? $default))
<form method="post" action="/directory/{{ $section }}{{ $row ? '/'.$row->id : '' }}" class="form-grid entry-form">@csrf
<input type="hidden" name="_record" value="{{ $row->id ?? '' }}">
<label>Name<input name="name" value="{{ $value('name') }}" maxlength="120" required></label>
@if($person)
<label>Email<input type="email" name="email" value="{{ $value('email') }}" required></label>
<label>Phone<input name="phone" value="{{ $value('phone') }}"></label>
<label>Company<input name="company" value="{{ $value('company') }}"></label>
<label>{{ $row ? 'New password (optional)' : 'Password' }}<input type="password" name="password" minlength="12" maxlength="72" autocomplete="new-password" @required(!$row)></label>
@if($row)<label>Account status<select name="disabled"><option value="0" @selected(!$row->disabled_at)>Active</option><option value="1" @selected($row->disabled_at)>Disabled</option></select></label>@endif
@endif
@if($section === 'employees')
<label>Role<select name="role">@foreach(['sales'=>'Sales manager','designer'=>'Designer','craftsman'=>'Craftsman','accountant'=>'Accountant'] as $key=>$label)<option value="{{ $key }}" @selected($value('role')===$key)>{{ $label }}</option>@endforeach</select></label>
<label>Daily capacity (hours)<input type="number" min="1" max="24" name="daily_capacity" value="{{ $value('daily_capacity',8) }}" required></label>
@endif
@if($section === 'materials')
<label>Unit<input name="unit" value="{{ $value('unit') }}" placeholder="Sheets, metres, pieces" required></label>
<label>Available stock<input type="number" min="0" name="stock" value="{{ $value('stock',0) }}" required></label>
@endif
<div><button class="button">{{ $row ? 'Save changes' : 'Add record' }}</button></div>
</form>