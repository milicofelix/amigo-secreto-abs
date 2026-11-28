<?php

namespace App\Http\Controllers\AmigoSecreto;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\AmigoSecreto\Group;
use App\Models\AmigoSecreto\Participant;
use App\Services\VerifiedParticipantIdentity;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ParticipantController extends Controller
{
    public function create(Group $group)
    {
        if ($group->draws()->active()->exists()) {
            return redirect()->route('groups.edit', $group);
        }

        return view('amigo-secreto.participants.create', compact('group'));
    }

    public function store(Request $request, Group $group)
    {
        $validated = $this->validateParticipant($request);

        // 🔐 Gera a chave secreta automaticamente
        $validated['secret_key'] = strtoupper(\Str::random(6));

        $group->modifyRoster(function (Group $locked) use ($request, $validated) {
            if ($request->hasFile('photo')) {
                $validated['photo'] = $request->file('photo')->store('participants', 'local');
            }

            $locked->participants()->create($validated);
        });

        return redirect()->route('groups.edit', $group)->with('success', 'Participante adicionado!');
    }

    public function edit(Group $group, Participant $participant)
    {
        if ($group->draws()->active()->exists()) {
            return redirect()->route('groups.edit', $group);
        }

        return view('amigo-secreto.participants.edit', compact('group', 'participant'));
    }

    public function update(Request $request, Group $group, Participant $participant)
    {
        $validated = $this->validateParticipant($request);

        $group->modifyRoster(function (Group $locked) use ($request, $validated, $participant) {
            $member = $locked->participants()->findOrFail($participant->id);
            foreach (['email' => $member->emailIsLocked(), 'whatsapp' => $member->whatsappIsLocked()] as $field => $lockedContact) {
                if (!$lockedContact || !array_key_exists($field, $validated)) {
                    continue;
                }
                $stored = $field === 'email' ? $member->contactEmail() : $member->contactWhatsapp();
                if ($validated[$field] !== $stored) {
                    throw ValidationException::withMessages([$field => 'O contato está vinculado a uma conta ou convite. Para corrigir um convite novo, revogue-o primeiro.']);
                }
                unset($validated[$field]);
            }

            if ($request->hasFile('photo')) {
                $validated['photo'] = $request->file('photo')->store('participants', 'local');
            }

            $member->update($validated);
        });

        return redirect()->route('groups.edit', $group)->with('success', 'Participante atualizado!');
    }

    private function validateParticipant(Request $request): array
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'whatsapp' => ['bail', 'nullable', 'string', 'max:32', 'regex:/\A\+?[0-9 ().-]+\z/', function ($attribute, $value, $fail) {
                $digits = preg_replace('/\D/', '', $value);
                $length = strlen($digits);
                if ($length < 8 || $length > 15 || (!str_starts_with($value, '+') && !in_array($length, [10, 11]) && !preg_match('/\A55[0-9]{10,11}\z/', $digits))) {
                    $fail('Informe o DDD e o número, ou use + e o código do país.');
                }
            }],
            'wishlist' => 'nullable|string',
            'photo' => 'nullable|bail|image|max:2048',
        ], [
            'name.required' => 'Informe o nome do participante.',
            'email.email' => 'Informe um e-mail válido, como nome@exemplo.com.',
            'whatsapp.regex' => 'Informe um telefone válido, como (11) 91234-5678.',
            'whatsapp.max' => 'Informe o DDD e o número, ou use + e o código do país.',
            'photo.image' => 'Escolha novamente uma imagem válida em JPG, PNG, WebP, GIF ou BMP.',
            'photo.max' => 'A foto deve ter até 2 MB. Escolha uma imagem menor.',
            'photo.uploaded' => 'Não foi possível receber a foto. Selecione novamente uma imagem de até 2 MB.',
        ]);

        if (isset($validated['whatsapp']) && strlen($validated['whatsapp']) > 20) {
            $prefix = str_starts_with($validated['whatsapp'], '+') ? '+' : '';
            $validated['whatsapp'] = $prefix.preg_replace('/\D/', '', $validated['whatsapp']);
        }

        return $validated;
    }

    public function destroy(Group $group, Participant $participant, VerifiedParticipantIdentity $identities)
    {
        $group->modifyRoster(function (Group $locked) use ($participant, $identities) {
            $member = $locked->participants()->findOrFail($participant->id);
            if ($member->identity_id) {
                $identities->record('membership_removed', $member->identity_id, $locked->id);
                $locked->joinRequests()->where('identity_id', $member->identity_id)->delete();
            }
            $member->delete();
        });
        return redirect()->route('groups.edit', $group)->with('success', 'Participante removido!');
    }

    public function photo(Group $group, Participant $participant)
    {
        $path = $participant->photo;
        abort_unless(is_string($path) && preg_match('~\Aparticipants/[A-Za-z0-9_-]+\.(?:jpe?g|png|webp|gif|bmp)\z~i', $path), 404);

        $disk = Storage::disk('local');
        if (!$disk->exists($path)) {
            $disk = Storage::disk('public');
        }
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, headers: [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
