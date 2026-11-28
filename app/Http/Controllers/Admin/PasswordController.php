<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Lets each admin replace the temporary password they were given
 * with one only they know.
 */
class PasswordController extends Controller
{
    public function edit(): View
    {
        return view('admin.password');
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(10), 'different:current_password'],
        ], [
            'current_password.required' => 'Ju lutem shkruani fjalëkalimin aktual.',
            'current_password.current_password' => 'Fjalëkalimi aktual nuk është i saktë.',
            'password.required' => 'Ju lutem shkruani fjalëkalimin e ri.',
            'password.confirmed' => 'Fjalëkalimet e reja nuk përputhen.',
            'password.min' => 'Fjalëkalimi i ri duhet të ketë të paktën 10 karaktere.',
            'password.different' => 'Fjalëkalimi i ri duhet të jetë ndryshe nga ai aktual.',
        ]);

        $request->user()->update(['password' => $validated['password']]);
        $request->session()->regenerate();

        return redirect()->route('admin.password.edit')->with('status', 'Fjalëkalimi u ndryshua me sukses.');
    }
}
