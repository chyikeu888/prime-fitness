<a href="{{ route('home') }}" class="brand" aria-label="Prime Fitness Studio × Asah">
    <img src="{{ asset('images/logo.png') }}" alt="Prime Fitness" class="brand-logo-main">
    <span @if(!empty($textClass)) class="{{ $textClass }}" @endif>PRIME <small>FITNESS STUDIO</small></span>
    <span class="brand-partner-divider" aria-hidden="true"></span>
    <img src="{{ asset('images/asah-partner.png') }}" alt="Asah led by Dicoding supported by GoTo" class="brand-partner-logo">
</a>
