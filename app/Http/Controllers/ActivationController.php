<?php

namespace App\Http\Controllers;

use App\Services\Activation\Activation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class ActivationController extends Controller
{
    public function show(Activation $activation)
    {
        return $activation->required() ? view('activation.show') : redirect()->route('site.home');
    }

    public function store(Request $request, Activation $activation)
    {
        if (! $activation->required()) {
            return redirect()->route('site.home');
        }

        $validated = $request->validate(['key' => ['required', 'string', 'max:255']], ['key.required' => 'Vul je key in.']);

        try {
            $valid = $activation->activate($validated['key']);
        } catch (RuntimeException $exception) {
            Log::error($exception->getMessage());

            return back()->withInput()->withErrors(['key' => 'We kunnen je key nu niet controleren. Probeer het over een paar minuten opnieuw.']);
        }

        return $valid
            ? redirect()->route('site.home')
            : back()->withInput()->withErrors(['key' => 'Deze key bestaat niet. Controleer of je hem goed hebt overgenomen.']);
    }
}
