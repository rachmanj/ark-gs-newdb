@if (! empty($dashboardLoadError))
    <div class="alert alert-warning alert-dismissible">
        <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
        <i class="fas fa-exclamation-triangle"></i>
        {{ $dashboardLoadError }}
    </div>
@endif