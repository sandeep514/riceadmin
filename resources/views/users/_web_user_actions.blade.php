<a href="{{ route('view.user', $model->id) }}" class="btn btn-info btn-xs">View</a>
@php
    $hasPlan = $model->getWebUserSubscription !== null;
@endphp
@if((int) ($model->is_active_by_admin ?? 0) === 0)
    <a href="{{ route('list.web.change.status.user', $model->id) }}" class="btn btn-success btn-xs" onclick="return confirm('Activate this user?');" title="{{ $hasPlan ? '' : 'Activation needs a subscription' }}">Activate</a>
    @if(! $hasPlan)
        <span class="text-muted" style="margin-left:4px">(no plan)</span>
    @endif
@elseif((int) ($model->is_deactivated ?? 0) === 1)
    <a href="{{ route('list.web.change.status.user', $model->id) }}" class="btn btn-success btn-xs" onclick="return confirm('Re-activate this user?');">Re-Activate</a>
@else
    <a href="{{ route('list.web.change.status.user', $model->id) }}" class="btn btn-danger btn-xs" onclick="return confirm('De-activate this user?');">De-Activate</a>
@endif
