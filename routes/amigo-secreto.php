<?php

use App\Http\Controllers\AmigoSecreto\AsDrawController;
use App\Http\Controllers\AmigoSecreto\DashboardController;
use App\Http\Controllers\AmigoSecreto\DrawChatController;
use App\Http\Controllers\AmigoSecreto\GroupController;
use App\Http\Controllers\AmigoSecreto\GroupJoinController;
use App\Http\Controllers\AmigoSecreto\ParticipantIdentityController;
use App\Http\Controllers\AmigoSecreto\ParticipantController;
use App\Http\Controllers\AmigoSecreto\ParticipantImportController;
use App\Http\Controllers\AmigoSecreto\ParticipantInvitationController;
use App\Http\Controllers\AmigoSecreto\ParticipantPwaController;
use App\Http\Controllers\AmigoSecreto\ParticipantRecoveryController;
use App\Http\Controllers\AmigoSecreto\ParticipantStatusController;
use App\Http\Controllers\AmigoSecreto\RestrictionController;
use App\Http\Controllers\AmigoSecreto\RevealController;
use App\Http\Controllers\AmigoSecreto\SuperAdminGroupsController;
use App\Http\Controllers\AmigoSecreto\SuperAdminOrganizerRequestsController;
use App\Http\Middleware\CountUniqueVisitor;
use App\Http\Middleware\VerifyPwaParticipant;
use App\Http\Middleware\ViewAmigoSecretoGroup;
use App\Models\AmigoSecreto\Group;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'home'])
    ->middleware([VerifyPwaParticipant::class, CountUniqueVisitor::class])->name('home');

Route::get('super-admin/grupos', [SuperAdminGroupsController::class, 'index'])
    ->middleware(['auth', 'can:access-super-admin', 'cache.headers:private;no_store'])
    ->name('super-admin.groups');

Route::prefix('super-admin/solicitacoes-organizador')->name('super-admin.organizer-requests.')
    ->middleware(['auth', 'can:access-super-admin', 'cache.headers:private;no_store'])->group(function () {
        Route::get('/', [SuperAdminOrganizerRequestsController::class, 'index'])->name('index');
        Route::post('{application}/decisao', [SuperAdminOrganizerRequestsController::class, 'decide'])->name('decide');
        Route::post('{application}/reenviar', [SuperAdminOrganizerRequestsController::class, 'resend'])
            ->middleware('throttle:12,1')->name('resend');
    });

Route::middleware(['auth', 'can:access-organizer', 'cache.headers:private;no_store'])->group(function () {
    Route::get('groups', [GroupController::class, 'index'])->name('groups.index');
    Route::resource('groups', GroupController::class)->only(['create', 'store'])
        ->middleware('can:create,'.Group::class);
    Route::get('groups/{group}', [GroupController::class, 'show'])->middleware('can:view,group')->name('groups.show');
    Route::resource('groups', GroupController::class)->only(['edit', 'update', 'destroy'])
        ->middleware('can:manage,group');

    Route::prefix('groups/{group}')->middleware('can:manage,group')->scopeBindings()->group(function () {
        Route::get('participants/import', [ParticipantImportController::class, 'create'])->name('participants.import');
        Route::post('participants/import', [ParticipantImportController::class, 'store'])->name('participants.import.store');
        Route::resource('participants', ParticipantController::class)->except(['index', 'show']);
        Route::get('participants/{participant}/qr', [ParticipantInvitationController::class, 'show'])->name('participants.qr');
        Route::post('participants/{participant}/qr', [ParticipantInvitationController::class, 'store'])->name('participants.invite.store');
        Route::delete('participants/{participant}/qr', [ParticipantInvitationController::class, 'destroy'])->name('participants.invite.destroy');
        Route::get('participants/{participant}/photo', [ParticipantController::class, 'photo'])->name('participants.photo');
        Route::patch('participants/{participant}/participacao', [ParticipantStatusController::class, 'manageResponse'])->name('participants.respond');
        Route::post('ingresso', [GroupJoinController::class, 'store'])->name('groups.join.store');
        Route::delete('ingresso', [GroupJoinController::class, 'destroy'])->name('groups.join.destroy');
        Route::post('ingresso/{joinRequest}/aprovar', [GroupJoinController::class, 'approve'])->name('groups.join.approve');
        Route::post('restrictions', [RestrictionController::class, 'store'])->name('restrictions.store');
        Route::delete('restrictions/{restriction}', [RestrictionController::class, 'destroy'])->name('restrictions.destroy');
        Route::patch('draw/revelacao', [GroupController::class, 'scheduleReveal'])->name('draw.schedule');
        Route::post('draw/cancelar', [AsDrawController::class, 'cancel'])->name('draw.cancel');
        Route::post('draw/viabilidade', [AsDrawController::class, 'check'])->name('draw.check');
        Route::post('draw', [AsDrawController::class, 'store'])->name('draw.store');
        Route::get('start-draw', [DashboardController::class, 'startDraw'])->name('dashboard.start-draw');
    });

    Route::prefix('dashboard')->group(function () {
        Route::get('/', [DashboardController::class, 'home'])->name('dashboard.home');
        Route::get('select-group', [DashboardController::class, 'selectGroup'])
            ->middleware(VerifyPwaParticipant::class)->name('dashboard.select');
    });
});

Route::middleware([VerifyPwaParticipant::class, ViewAmigoSecretoGroup::class])->group(function () {
    Route::get('groups/{group}/draw/result', [AsDrawController::class, 'show'])->name('draw.show');
    Route::get('reveal/list/{group}', [RevealController::class, 'listRevealed'])->name('reveal.list');
    Route::get('dashboard/{group}', [DashboardController::class, 'index'])->whereNumber('group')->name('amigo.dashboard');
    Route::get('dashboard/{group}/revelados', [DashboardController::class, 'revealedFriends'])
        ->whereNumber('group')->name('dashboard.revealed-friends');
});

Route::prefix('reveal')->middleware(VerifyPwaParticipant::class)->group(function () {
    Route::get('{participant}', [RevealController::class, 'legacy'])->name('reveal.form');
    Route::get('result/{participant}', [RevealController::class, 'legacy'])->name('reveal.result');
    Route::get('key/{key}', [RevealController::class, 'legacy'])->name('reveal.by.key');
});

Route::middleware(VerifyPwaParticipant::class)->group(function () {
    Route::get('participante/acesso', [ParticipantIdentityController::class, 'show'])->name('participant.identity');
    Route::post('participante/acesso/enviar', [ParticipantIdentityController::class, 'requestLink'])
        ->middleware('throttle:verified-participant-link')->name('participant.identity.link');
    Route::post('participante/acesso/confirmar', [ParticipantIdentityController::class, 'verify'])
        ->middleware('throttle:verified-participant-code')->name('participant.identity.verify');
    Route::post('participante/acesso/grupo', [ParticipantIdentityController::class, 'select'])->name('participant.identity.select');
    Route::post('participante/acesso/email', [ParticipantIdentityController::class, 'changeEmail'])
        ->middleware('throttle:verified-participant-link')->name('participant.identity.email');
    Route::post('participante/acesso/whatsapp', [ParticipantIdentityController::class, 'requestPhone'])
        ->middleware('throttle:verified-participant-whatsapp')->name('participant.identity.whatsapp');
    Route::post('participante/acesso/whatsapp/confirmar', [ParticipantIdentityController::class, 'verifyPhone'])
        ->middleware('throttle:verified-participant-code')->name('participant.identity.whatsapp.verify');
    Route::post('participante/acesso/celular', [ParticipantIdentityController::class, 'changePhone'])
        ->middleware('throttle:verified-participant-whatsapp')->name('participant.identity.phone');
    Route::get('meu-amigo', [ParticipantPwaController::class, 'show'])->name('pwa.participant');
    Route::prefix('meu-amigo/chat/{conversation}')
        ->where(['conversation' => '[0-9a-fA-F]{8}-(?:[0-9a-fA-F]{4}-){3}[0-9a-fA-F]{12}'])
        ->name('pwa.chat.')->group(function () {
            Route::get('', [DrawChatController::class, 'show'])->name('show');
            Route::get('mensagens', [DrawChatController::class, 'messages'])->name('messages');
            Route::post('mensagens', [DrawChatController::class, 'send'])->name('send');
            Route::post('lida', [DrawChatController::class, 'read'])->name('read');
            Route::post('silenciar', [DrawChatController::class, 'mute'])->name('mute');
        });
    Route::post('meu-amigo/verificar', [ParticipantPwaController::class, 'verify'])
        ->middleware('throttle:participant-code')->name('pwa.participant.verify');
    Route::patch('meu-amigo/email', [ParticipantPwaController::class, 'emailPreference'])->name('pwa.participant.email');
    Route::patch('meu-amigo/participacao', [ParticipantStatusController::class, 'respond'])->name('pwa.participant.respond');
    Route::patch('meu-amigo/desejos', [ParticipantStatusController::class, 'wishlist'])->name('pwa.participant.wishlist');
    Route::post('meu-amigo/recuperar', [ParticipantRecoveryController::class, 'store'])
        ->middleware('throttle:participant-recovery')->name('pwa.participant.recover');
    Route::post('meu-amigo/sair', [ParticipantPwaController::class, 'logout'])->name('pwa.participant.logout');
    Route::post('meu-amigo/notificacoes', [ParticipantPwaController::class, 'subscribe'])
        ->middleware('throttle:20,1')->name('pwa.push.subscribe');
    Route::delete('meu-amigo/notificacoes', [ParticipantPwaController::class, 'unsubscribe'])->name('pwa.push.unsubscribe');
    Route::post('meu-amigo/notificacoes/status', [ParticipantPwaController::class, 'pushStatus'])
        ->middleware('throttle:30,1')->name('pwa.push.status');
    Route::post('participant/status/update', [ParticipantStatusController::class, 'update'])->name('participant.status.update');
});
