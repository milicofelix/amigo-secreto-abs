<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\OrganizerEnrollment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrganizerRequestController extends Controller
{
    public function create()
    {
        return view('auth.organizer-request');
    }

    public function store(Request $request, OrganizerEnrollment $enrollment)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email:rfc', 'max:255'],
        ]);
        $email = Str::lower($data['email']);
        $limit = hash_hmac('sha256', 'organizer-request:'.$email, config('app.key'));
        RateLimiter::attempt($limit, 3, fn () => $enrollment->submit($data['name'], $email), 3600);

        return redirect()->route('organizer-request.create')
            ->with('status', 'Se o endereço puder receber uma nova solicitação, enviaremos um link de confirmação. Confira a caixa de entrada e o spam.');
    }

    public function link(string $stage, int $id)
    {
        return response()->view('auth.organizer-request-link', compact('stage', 'id'), headers: ['Referrer-Policy' => 'no-referrer']);
    }

    public function redeem(Request $request, string $stage, int $id, OrganizerEnrollment $enrollment)
    {
        $data = $request->validate(['token' => ['required', 'string', 'regex:/\A[a-f0-9]{64}\z/']], [
            'token.required' => 'Abra o link completo enviado por e-mail.',
            'token.regex' => 'O link informado é inválido.',
        ]);
        try {
            $enrollment->redeem($id, $stage, $data['token'], $request->only('password', 'password_confirmation'));
        } catch (ValidationException $exception) {
            if ($request->expectsJson() || !$exception->validator->errors()->has('password')) {
                throw $exception;
            }

            return response()->view('auth.organizer-request-link', [
                'stage' => $stage, 'id' => $id, 'retryToken' => $data['token'],
                'passwordError' => $exception->validator->errors()->first('password'),
            ], 422, ['Cache-Control' => 'private, no-store', 'Referrer-Policy' => 'no-referrer']);
        }

        return redirect()->route($stage === 'confirm' ? 'organizer-request.create' : 'login')
            ->with('status', $stage === 'confirm'
                ? 'E-mail confirmado. Seu pedido aguarda a análise do Super Admin. Você receberá a decisão por e-mail.'
                : 'Conta de organizador ativada. Entre com seu e-mail e sua senha.');
    }
}
