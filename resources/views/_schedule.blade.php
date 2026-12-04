<div class="table-wrap"><table>
<thead><tr><th>Work date</th><th>Craftsman</th><th>Planned hours</th></tr></thead>
<tbody>
@forelse($schedule as $assignment)
<tr><td>{{ $assignment->production_date }} @if($assignment->production_date > $order->due_date)<span class="pill">After delivery deadline</span>@endif</td><td>{{ $assignment->craftsman }}</td><td>{{ $assignment->hours }}</td></tr>
@empty<tr><td colspan="3">No assignments scheduled.</td></tr>@endforelse
</tbody></table></div>
