@php
    $avUser = $user ?? auth()->user();
    $avUrl = $avUser?->avatar_url;
    $avInitials = $initials ?? ($avUser?->initials ?: 'KM');
@endphp
<div class="avatar-circle" style="overflow: hidden;">
    @if($avUrl)
        <img src="{{ $avUrl }}" alt="Foto Profil" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%; display: block;">
    @else
        {{ $avInitials }}
    @endif
</div>
