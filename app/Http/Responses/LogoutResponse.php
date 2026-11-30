<?php

namespace App\Http\Responses;

use Filament\Auth\Http\Responses\Contracts\LogoutResponse as ContractsLogoutResponse;
use Illuminate\Support\Facades\Cookie;

class LogoutResponse implements ContractsLogoutResponse
{
    public function toResponse($request)
    {
        $response = redirect()
            ->route('filament.auth.auth.login');

        foreach ($request->cookies->keys() as $cookie) {
            $response->withCookie(
                Cookie::forget(
                    $cookie,
                    config('session.path', '/'),
                    config('session.domain')
                )
            );
        }

        $response->headers->set(
            'Clear-Site-Data',
            '"cookies"'
        );

        return $response;
    }
}
