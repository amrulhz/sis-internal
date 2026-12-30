<div class="sis-help-modal">
    @if(!empty($intro))
        <div class="sis-help-intro">{{ $intro }}</div>
    @endif

    @if(!empty($items))
        <div class="sis-help-list">
            @foreach($items as $title => $description)
                <div class="sis-help-item">
                    <strong>{{ $title }}</strong>
                    <span>{{ $description }}</span>
                </div>
            @endforeach
        </div>
    @endif
</div>
