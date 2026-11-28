{{-- Nome --}}
<div class="mb-4">
    <label class="block font-semibold mb-1">Nome</label>
    <input type="text"
           name="name"
           value="{{ old('name', $participant->name ?? '') }}"
           class="w-full border rounded p-2"
           required>
    @error('name')
        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
    @enderror
</div>

{{-- Foto do participante --}}
<div class="mb-4">
    <label class="block font-semibold mb-1">Foto (opcional)</label>
    <input type="file" name="photo" accept=".jpg,.jpeg,.png,.webp,.gif,.bmp"
           class="w-full border rounded p-2">
    <p class="text-sm text-gray-600 mt-1">JPG, PNG, WebP, GIF ou BMP, até 2 MB.</p>

    @if(isset($participant) && $participant->photo)
        <img src="{{ route('participants.photo', [$group, $participant], absolute: false) }}"
             class="w-20 h-20 rounded-full mt-2 border shadow">
    @endif

    @error('photo')
        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
    @enderror
</div>

{{-- Email --}}
<div class="mb-4">
    <label class="block font-semibold mb-1">E-mail (opcional)</label>
    <input type="email"
           name="email" @disabled(isset($participant) && ($participant->identity_id || $participant->invite_identity_hash || $participant->expected_identity_hash))
           value="{{ old('email', $participant->email ?? '') }}"
           class="w-full border rounded p-2">
    @if (isset($participant) && ($participant->identity_id || $participant->invite_identity_hash || $participant->expected_identity_hash))
        <p class="mt-1 text-sm text-gray-700">E-mail vinculado a uma conta ou a um convite.</p>
    @endif
    @error('email')
        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
    @enderror
</div>

{{-- WhatsApp --}}
<div class="mb-4">
    <label class="block font-semibold mb-1">WhatsApp (opcional)</label>
    <input type="text"
           name="whatsapp" @disabled(isset($participant) && ($participant->identity_id || $participant->invite_identity_phone_hash || $participant->expected_identity_phone_hash))
           value="{{ old('whatsapp', $participant->whatsapp ?? '') }}"
           class="w-full border rounded p-2"
           placeholder="(11) 91234-5678">
    @error('whatsapp')
        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
    @enderror
</div>

{{-- Lista de desejos --}}
<div class="mb-4">
    <label class="block font-semibold mb-1">Lista de desejos (opcional)</label>
    <textarea name="wishlist"
              rows="3"
              class="w-full border rounded p-2">{{ old('wishlist', $participant->wishlist ?? '') }}</textarea>
    @error('wishlist')
        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
    @enderror
</div>
