<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Password;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;

class PasswordResetLinkRequestResponse implements FailedPasswordResetLinkRequestResponse
{
    /**
     * Create an HTTP response that does not disclose whether the submitted email exists.
     */
    public function toResponse($request)
    {
        return $request->wantsJson()
            ? new JsonResponse(['message' => trans(Password::RESET_LINK_SENT)], 200)
            : back()->with('status', trans(Password::RESET_LINK_SENT));
    }
}
