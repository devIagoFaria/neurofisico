<?php

namespace App\Http\Responses;

use App\Models\Role;
use Filament\Auth\Http\Responses\Contracts\LoginResponse as ContractsLoginResponse;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Livewire\Features\SupportRedirects\Redirector;
use App\Filament\Resources\Appointments\AppointmentResource;

class LoginResponse implements ContractsLoginResponse
{
    public function toResponse($request): RedirectResponse | Redirector
    {
        $user = getLogInUser();

        if ($user && !($user->hasRole('patient') && blank($user->email)) && getSettingValue('email_verified') && !$user->email_verified_at)
        {
            Auth::logout();
            Notification::make()
                ->title('Account Inactive')
                ->body(__('messages.setting.do_not_allow_to_login_without_email_verification'))
                ->danger()
                ->persistent()
                ->send();
            return redirect()->route('filament.auth.auth.login');
        }

        if ($user) {

            if ($user->hasRole('patient')) {
                return redirect()->to(
                    AppointmentResource::getUrl(
                        'index',
                        panel: 'patient'
                    )
                );
            }

            $loginURL = getDashboardURL() ?? null;

            if ($loginURL) {
                return redirect()->to($loginURL);
            }
        }

        return redirect()->to(
            Filament::getCurrentPanel()->getUrl()
        );
    }
}
