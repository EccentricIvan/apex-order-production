<div class="table-wrap"><table><thead><tr><th>Order</th><th>Client</th><th>Stage</th><th>Delivery due</th></tr></thead><tbody>
@forelse($items as $item)
<tr><td><a class="table-link" href="/orders/{{ $item->id }}">{{ $item->title }}</a><small>{{ $item->number }}</small></td><td>{{ $item->client }}</td><td><x-status-badge :status="$item->stage" /></td><td>{{ $item->due_date }}</td></tr>
@empty<tr><td colspan="4"><div class="empty-state"><img src="{{ asset('images/empty-orders.svg') }}" alt=""><span>No orders found.</span></div></td></tr>@endforelse
</tbody></table></div>