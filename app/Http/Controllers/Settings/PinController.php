<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\PinUpdateRequest;
use Illuminate\Http\RedirectResponse;

class PinController extends Controller
{
    public function update(PinUpdateRequest $request): RedirectResponse
    {
        $request->user()->forceFill(['pin_hash' => $request->string('pin')->toString()])->save();

        return back();
    }
}
