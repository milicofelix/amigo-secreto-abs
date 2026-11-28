@php
    $contact = $participant ?? null;
    $emailLocked = $contact && ($contact->identity_id || $contact->invite_identity_hash || $contact->expected_identity_hash);
    $phoneLocked = $contact && ($contact->identity_id || $contact->invite_identity_phone_hash || $contact->expected_identity_phone_hash);
@endphp

<div class="as-form-grid">
    <div class="as-field as-field-wide">
        <label for="participant-name">Nome completo</label>
        <input id="participant-name" name="name" value="{{ old('name', $contact?->name) }}"
               autocomplete="name" maxlength="255" required placeholder="Nome"
               @if ($contact) data-original-value="{{ $contact->name }}" @endif
               @error('name') aria-invalid="true" aria-describedby="participant-name-error" @enderror>
        @error('name') <p id="participant-name-error" class="as-field-error">{{ $message }}</p> @enderror
    </div>

    <div class="as-field">
        <label for="participant-email">E-mail</label>
        <input id="participant-email" type="email" name="email" value="{{ old('email', $contact?->email) }}"
               autocomplete="email" inputmode="email" autocapitalize="off" spellcheck="false" maxlength="255"
               placeholder="nome@exemplo.com" data-email @disabled($emailLocked)
               @if ($contact) data-original-value="{{ $contact->email }}" @endif
               @error('email') aria-invalid="true" aria-describedby="participant-email-error" @enderror>
        @if ($emailLocked) <p class="as-field-help">E-mail vinculado a uma conta ou convite.</p> @endif
        @error('email') <p id="participant-email-error" class="as-field-error">{{ $message }}</p> @enderror
    </div>

    <div class="as-field">
        <label for="participant-whatsapp">WhatsApp</label>
        <input id="participant-whatsapp" type="tel" name="whatsapp" value="{{ old('whatsapp', $contact?->whatsapp) }}"
               autocomplete="tel" inputmode="tel" maxlength="32" placeholder="(11) 91234-5678"
               data-phone-br @disabled($phoneLocked)
               @if ($contact) data-original-value="{{ $contact->whatsapp }}" @endif
               aria-describedby="participant-whatsapp-help @error('whatsapp') participant-whatsapp-error @enderror"
               @error('whatsapp') aria-invalid="true" @enderror>
        <p id="participant-whatsapp-help" class="as-field-help">
            {{ $phoneLocked ? 'Número vinculado a uma conta ou convite.' : 'Inclua o DDD. Para outro país, use + e o código do país.' }}
        </p>
        @error('whatsapp') <p id="participant-whatsapp-error" class="as-field-error">{{ $message }}</p> @enderror
    </div>

    <div class="as-field">
        <label for="participant-wishlist">Lista de desejos <span>Opcional</span></label>
        <textarea id="participant-wishlist" name="wishlist" rows="2" placeholder="Ex. Livros e jogos de tabuleiro"
                  @if ($contact) data-original-value="{{ $contact->wishlist }}" @endif
                  @error('wishlist') aria-invalid="true" aria-describedby="participant-wishlist-error" @enderror>{{ old('wishlist', $contact?->wishlist) }}</textarea>
        @error('wishlist') <p id="participant-wishlist-error" class="as-field-error">{{ $message }}</p> @enderror
    </div>

    <div class="as-field">
        <label for="participant-photo">Foto <span>Opcional</span></label>
        <input id="participant-photo" type="file" name="photo" accept=".jpg,.jpeg,.png,.webp,.gif,.bmp"
               aria-describedby="participant-photo-help @error('photo') participant-photo-error @enderror"
               @error('photo') aria-invalid="true" @enderror>
        <p id="participant-photo-help" class="as-field-help">JPG, PNG, WebP, GIF ou BMP, até 2 MB.</p>
        @if ($contact?->photo)
            <img src="{{ route('participants.photo', [$group, $contact], absolute: false) }}"
                 class="as-field-avatar" alt="Foto atual">
        @endif
        @error('photo') <p id="participant-photo-error" class="as-field-error">{{ $message }}</p> @enderror
    </div>
</div>
