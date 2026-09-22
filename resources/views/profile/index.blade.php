@extends('layouts.app', ['title' => 'Pengaturan Profil', 'header' => 'Profil & Akun Pengguna', 'subtitle' => 'Kelola informasi identitas dan keamanan kata sandi'])

@section('content')
<div class="max-w-6xl mx-auto space-y-5">
    <div class="rounded-3xl border border-slate-800/80 bg-gradient-to-r from-slate-900/90 via-slate-900/70 to-indigo-950/40 p-5 lg:p-6 shadow-xl backdrop-blur-xl">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="relative group">
                    <div class="w-20 h-20 rounded-2xl overflow-hidden bg-gradient-to-tr from-indigo-600 via-indigo-500 to-cyan-400 flex items-center justify-center shadow-lg shadow-indigo-500/20 ring-1 ring-white/10">
                        @if($user->profile_photo_url)
                            <img id="profile-photo-preview" src="{{ $user->profile_photo_url }}" alt="Foto profil {{ $user->name }}" class="w-full h-full object-cover">
                        @else
                            <span id="profile-photo-fallback" class="text-2xl font-bold text-white">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                            <img id="profile-photo-preview" src="" alt="Pratinjau foto profil" class="hidden w-full h-full object-cover">
                        @endif
                    </div>
                    <label for="profile_photo" class="absolute -right-2 -bottom-2 w-8 h-8 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white flex items-center justify-center cursor-pointer shadow-lg transition-colors" title="Pilih foto profil">
                        <i data-lucide="camera" class="w-4 h-4"></i>
                    </label>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-white">Foto Profil</h3>
                    <p class="text-sm text-slate-400">Gunakan foto JPG, PNG, atau WebP maksimal 2 MB.</p>
                    <p id="profile-photo-name" class="text-xs text-indigo-300 mt-1">{{ $user->profile_photo_path ? 'Foto profil tersimpan' : 'Belum ada foto profil' }}</p>
                </div>
            </div>
            <form id="profile-photo-form" method="POST" action="{{ route('profile.photo') }}" enctype="multipart/form-data" class="flex items-center gap-2">
                @csrf
                <input id="profile_photo" name="profile_photo" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only">
                <button type="button" id="choose-profile-photo" class="px-4 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-semibold rounded-xl shadow-lg shadow-indigo-600/25 transition-colors flex items-center gap-2">
                    <i data-lucide="camera" class="w-4 h-4"></i>
                    <span>Pilih foto</span>
                </button>
                <button type="submit" id="save-profile-photo" disabled class="px-4 py-2.5 bg-slate-700 text-slate-400 text-sm font-semibold rounded-xl transition-colors flex items-center gap-2 disabled:cursor-not-allowed">
                    <i data-lucide="upload" class="w-4 h-4"></i>
                    <span>Simpan foto</span>
                </button>
            </form>
        </div>
    </div>

    <div id="photo-crop-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/80 backdrop-blur-sm p-4" role="dialog" aria-modal="true" aria-labelledby="crop-title">
        <div class="w-full max-w-lg rounded-3xl border border-slate-700 bg-slate-900 shadow-2xl overflow-hidden">
            <div class="flex items-center justify-between px-5 py-4 border-b border-slate-800">
                <div><h3 id="crop-title" class="font-bold text-white">Atur Foto Profil</h3><p class="text-xs text-slate-400">Geser foto dan atur zoom sebelum digunakan.</p></div>
                <button type="button" id="close-crop-modal" class="p-2 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800" aria-label="Tutup crop"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <div class="p-5 space-y-4">
                <div class="relative mx-auto w-full max-w-sm aspect-square rounded-2xl overflow-hidden bg-slate-950 border border-indigo-500/40">
                    <canvas id="crop-canvas" class="w-full h-full cursor-grab active:cursor-grabbing"></canvas>
                </div>
                <label class="block text-xs text-slate-400">Zoom
                    <input id="crop-zoom" type="range" min="1" max="3" step="0.01" value="1" class="mt-2 w-full accent-indigo-500">
                </label>
                <div class="flex justify-end gap-2">
                    <button type="button" id="cancel-crop" class="px-4 py-2.5 rounded-xl border border-slate-700 text-slate-300 hover:bg-slate-800 text-sm font-semibold">Batal</button>
                    <button type="button" id="apply-crop" class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-semibold">Gunakan Foto</button>
                </div>
            </div>
        </div>
    </div>

    <div class="rounded-3xl border border-slate-800/80 bg-gradient-to-r from-slate-900/90 via-slate-900/70 to-indigo-950/40 p-5 lg:p-6 shadow-xl backdrop-blur-xl">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 rounded-2xl bg-gradient-to-tr from-indigo-600 via-indigo-500 to-cyan-400 flex items-center justify-center shadow-lg shadow-indigo-500/20 ring-1 ring-white/10">
                    <i data-lucide="user-cog" class="w-7 h-7 text-white"></i>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-white">Profil & Keamanan Akun</h3>
                    <p class="text-sm text-slate-400">Perbarui identitas, email, dan kata sandi akun Anda di satu tempat.</p>
                </div>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                <div class="rounded-2xl border border-slate-800 bg-slate-900/70 px-3 py-2">
                    <p class="text-slate-400">Role</p>
                    <p class="mt-1 font-semibold text-white">{{ $user->role === 'superadmin' ? 'Superadmin (LCU)' : 'Pegawai' }}</p>
                </div>
                <div class="rounded-2xl border border-slate-800 bg-slate-900/70 px-3 py-2">
                    <p class="text-slate-400">No. Pegawai</p>
                    <p class="mt-1 font-semibold text-white">{{ $user->employee_number ?? '-' }}</p>
                </div>
                <div class="rounded-2xl border border-slate-800 bg-slate-900/70 px-3 py-2 col-span-2 sm:col-span-1">
                    <p class="text-slate-400">Email</p>
                    <p class="mt-1 font-semibold text-white truncate">{{ $user->email }}</p>
                </div>
                <div class="rounded-2xl border border-slate-800 bg-slate-900/70 px-3 py-2 col-span-2 sm:col-span-1">
                    <p class="text-slate-400">Nama</p>
                    <p class="mt-1 font-semibold text-white truncate">{{ $user->name }}</p>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-5 items-start">
        <div class="rounded-3xl border border-slate-800/80 bg-slate-900/80 shadow-xl backdrop-blur-xl overflow-hidden">
            <div class="flex items-center gap-3 px-5 py-4 border-b border-slate-800 bg-slate-900/60">
                <div class="w-10 h-10 rounded-xl bg-indigo-500/10 text-indigo-400 flex items-center justify-center">
                    <i data-lucide="user" class="w-5 h-5"></i>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-white">Informasi Akun Saya</h3>
                    <p class="text-xs text-slate-400">Data profil yang tersimpan di sistem LCU</p>
                </div>
            </div>

            <form method="POST" action="{{ route('profile.update') }}" class="p-5 space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1.5">Role / Peran</label>
                        <input type="text" value="{{ $user->role === 'superadmin' ? 'Superadmin (LCU)' : 'Pegawai' }}" disabled class="w-full px-3 py-2.5 bg-slate-800/50 border border-slate-700/60 rounded-xl text-slate-400 text-sm cursor-not-allowed">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1.5">No. Pegawai</label>
                        <input type="text" value="{{ $user->employee_number ?? '-' }}" disabled class="w-full px-3 py-2.5 bg-slate-800/50 border border-slate-700/60 rounded-xl text-slate-400 text-sm cursor-not-allowed">
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-300 uppercase tracking-wider mb-1.5">Nama Lengkap</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full px-3 py-2.5 bg-slate-800/70 border border-slate-700/80 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-300 uppercase tracking-wider mb-1.5">Alamat Email</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full px-3 py-2.5 bg-slate-800/70 border border-slate-700/80 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                <div class="pt-2 flex justify-end">
                    <button type="submit" class="px-4 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-semibold rounded-xl shadow-lg shadow-indigo-600/25 transition-colors flex items-center gap-2">
                        <i data-lucide="save" class="w-4 h-4"></i>
                        <span>Simpan Profil</span>
                    </button>
                </div>
            </form>
        </div>

        <div class="rounded-3xl border border-slate-800/80 bg-slate-900/80 shadow-xl backdrop-blur-xl overflow-hidden">
            <div class="flex items-center gap-3 px-5 py-4 border-b border-slate-800 bg-slate-900/60">
                <div class="w-10 h-10 rounded-xl bg-amber-500/10 text-amber-400 flex items-center justify-center">
                    <i data-lucide="lock" class="w-5 h-5"></i>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-white">Ganti Kata Sandi</h3>
                    <p class="text-xs text-slate-400">Perbarui kata sandi untuk keamanan akun Anda</p>
                </div>
            </div>

            <form method="POST" action="{{ route('profile.password') }}" class="p-5 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-[11px] font-semibold text-slate-300 uppercase tracking-wider mb-1.5">Password Saat Ini</label>
                    <input type="password" name="current_password" required class="w-full px-3 py-2.5 bg-slate-800/70 border border-slate-700/80 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-300 uppercase tracking-wider mb-1.5">Password Baru (Min. 8 karakter)</label>
                    <input type="password" name="password" required class="w-full px-3 py-2.5 bg-slate-800/70 border border-slate-700/80 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-slate-300 uppercase tracking-wider mb-1.5">Konfirmasi Password Baru</label>
                    <input type="password" name="password_confirmation" required class="w-full px-3 py-2.5 bg-slate-800/70 border border-slate-700/80 rounded-xl text-white text-sm focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>

                <div class="pt-2 flex justify-end">
                    <button type="submit" class="px-4 py-2.5 bg-amber-600 hover:bg-amber-500 text-white text-sm font-semibold rounded-xl shadow-lg shadow-amber-600/25 transition-colors flex items-center gap-2">
                        <i data-lucide="key-round" class="w-4 h-4"></i>
                        <span>Update Password</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    const photoInput = document.getElementById('profile_photo');
    const choosePhoto = document.getElementById('choose-profile-photo');
    const photoForm = document.getElementById('profile-photo-form');
    const savePhoto = document.getElementById('save-profile-photo');
    const modal = document.getElementById('photo-crop-modal');
    const canvas = document.getElementById('crop-canvas');
    const ctx = canvas.getContext('2d');
    const zoomInput = document.getElementById('crop-zoom');
    const preview = document.getElementById('profile-photo-preview');
    const fallback = document.getElementById('profile-photo-fallback');
    let image = null;
    let scale = 1;
    let offsetX = 0;
    let offsetY = 0;
    let dragging = false;
    let startX = 0;
    let startY = 0;

    const clampOffset = () => {
        if (!image) return;
        const size = 420;
        const baseScale = Math.max(size / image.width, size / image.height);
        const displayScale = baseScale * scale;
        const width = image.width * displayScale;
        const height = image.height * displayScale;
        const maxX = Math.max(0, (width - size) / 2);
        const maxY = Math.max(0, (height - size) / 2);
        offsetX = Math.min(maxX, Math.max(-maxX, offsetX));
        offsetY = Math.min(maxY, Math.max(-maxY, offsetY));
    };

    const drawCrop = () => {
        if (!image) return;
        const size = 420;
        canvas.width = size;
        canvas.height = size;
        ctx.fillStyle = '#020617';
        ctx.fillRect(0, 0, size, size);
        const baseScale = Math.max(size / image.width, size / image.height);
        const displayScale = baseScale * scale;
        const width = image.width * displayScale;
        const height = image.height * displayScale;
        clampOffset();
        ctx.drawImage(image, (size - width) / 2 + offsetX, (size - height) / 2 + offsetY, width, height);
    };

    const closeModal = () => {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    };

    const cancelCrop = () => {
        closeModal();
        photoInput.value = '';
        image = null;
    };

    choosePhoto.addEventListener('click', () => photoInput.click());
    photoInput.addEventListener('change', () => {
        const file = photoInput.files[0];
        if (!file) return;
        if (!file.type.startsWith('image/')) {
            photoInput.value = '';
            return;
        }
        image = new Image();
        image.onload = () => {
            scale = 1;
            offsetX = 0;
            offsetY = 0;
            zoomInput.value = '1';
            drawCrop();
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        };
        image.src = URL.createObjectURL(file);
    });

    zoomInput.addEventListener('input', () => {
        scale = Number(zoomInput.value);
        drawCrop();
    });

    canvas.addEventListener('pointerdown', (event) => {
        dragging = true;
        startX = event.clientX - offsetX;
        startY = event.clientY - offsetY;
        canvas.setPointerCapture(event.pointerId);
    });
    canvas.addEventListener('pointermove', (event) => {
        if (!dragging) return;
        offsetX = event.clientX - startX;
        offsetY = event.clientY - startY;
        drawCrop();
    });
    canvas.addEventListener('pointerup', () => { dragging = false; });
    canvas.addEventListener('pointercancel', () => { dragging = false; });

    document.getElementById('apply-crop').addEventListener('click', () => {
        canvas.toBlob((blob) => {
            const croppedFile = new File([blob], 'profile-photo.jpg', { type: 'image/jpeg' });
            const transfer = new DataTransfer();
            transfer.items.add(croppedFile);
            photoInput.files = transfer.files;
            preview.src = URL.createObjectURL(blob);
            preview.classList.remove('hidden');
            fallback?.classList.add('hidden');
            document.getElementById('profile-photo-name').textContent = 'Foto sudah di-crop, siap disimpan';
            savePhoto.disabled = false;
            savePhoto.classList.remove('bg-slate-700', 'text-slate-400');
            savePhoto.classList.add('bg-indigo-600', 'hover:bg-indigo-500', 'text-white');
            closeModal();
        }, 'image/jpeg', 0.9);
    });

    document.getElementById('cancel-crop').addEventListener('click', cancelCrop);
    document.getElementById('close-crop-modal').addEventListener('click', cancelCrop);
    modal.addEventListener('click', (event) => { if (event.target === modal) cancelCrop(); });
</script>
@endpush
@endsection