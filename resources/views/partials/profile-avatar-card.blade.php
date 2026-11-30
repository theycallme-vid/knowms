@php
    $avUrl = $user?->avatar_url;
    $avInitials = $initials ?? ($user?->initials ?: 'KM');
@endphp

<style>
    .kms-avatar-box {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0.75rem;
        margin-bottom: 0.85rem;
    }
    .kms-avatar-ring {
        width: 96px;
        height: 96px;
        border-radius: 50%;
        padding: 3px;
        background: linear-gradient(135deg, #F3D1D8 0%, #E2E8F0 100%);
        box-shadow: 0 6px 16px rgba(15, 23, 42, 0.08);
    }
    .kms-avatar-ring .settings-avatar-lg {
        width: 100%;
        height: 100%;
        border: 2px solid #FFFFFF;
        box-shadow: none;
    }
    .kms-avatar-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
    }
    .btn-avatar-upload {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.4rem;
        padding: 0.44rem 0.95rem;
        border-radius: 999px;
        font-size: 0.78rem;
        font-weight: 600;
        color: #85172C;
        background-color: #FDF2F4;
        border: 1px solid #F3D1D8;
        cursor: pointer;
        transition: all 0.16s ease;
    }
    .btn-avatar-upload:hover {
        background-color: #85172C;
        border-color: #85172C;
        color: #FFFFFF;
        box-shadow: 0 4px 10px rgba(133, 23, 44, 0.2);
    }
    .btn-avatar-remove {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.38rem;
        padding: 0.44rem 0.9rem;
        border-radius: 999px;
        font-size: 0.78rem;
        font-weight: 600;
        color: #DC2626;
        background-color: #FFFFFF;
        border: 1px solid #FECACA;
        cursor: pointer;
        transition: all 0.16s ease;
    }
    .btn-avatar-remove:hover {
        background-color: #FEF2F2;
        border-color: #FCA5A5;
        color: #B91C1C;
    }
</style>

<div class="kms-avatar-box">
    <div class="kms-avatar-ring">
        <div class="settings-avatar-lg mx-auto" id="profileAvatarPreview">
            @if($avUrl)
                <img src="{{ $avUrl }}" alt="Foto Profil {{ $user->nama }}">
            @else
                {{ $avInitials }}
            @endif
        </div>
    </div>

    <div class="kms-avatar-actions">
        <form method="POST" action="{{ route($avatarRoute) }}" enctype="multipart/form-data" class="m-0">
            @csrf
            <input type="file"
                   id="profileAvatarInput"
                   name="avatar"
                   class="d-none"
                   accept="image/png,image/jpeg,image/webp,image/gif"
                   onchange="if (this.files && this.files[0]) { this.form.submit(); }">
            <button type="button" class="btn-avatar-upload" onclick="document.getElementById('profileAvatarInput').click()">
                <i class="bi bi-camera"></i>
                <span>Ubah Foto</span>
            </button>
        </form>

        @if($avUrl)
            <form method="POST" action="{{ route($avatarDeleteRoute) }}" class="m-0" onsubmit="return confirm('Hapus foto profil akun ini?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-avatar-remove">
                    <i class="bi bi-trash3"></i>
                    <span>Hapus Foto</span>
                </button>
            </form>
        @endif
    </div>

    @if($errors->avatar->has('avatar'))
        <div class="settings-error text-center mt-0">{{ $errors->avatar->first('avatar') }}</div>
    @else
        <div class="fs-11 text-muted">JPG, PNG, WEBP, atau GIF &middot; Maks. 2 MB</div>
    @endif
</div>
