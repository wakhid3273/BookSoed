<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Closure;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register', [
            'faculties' => config('checkshot.faculties', []),
        ]);
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $allowedDomains = array_map(
            static fn (string $domain): string => strtolower($domain),
            config('booksoed.allowed_email_domains', ['unsoed.ac.id', 'mhs.unsoed.ac.id'])
        );

        $facultyCodes = array_keys(config('checkshot.faculties', []));

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nim_nip' => ['required', 'string', 'max:50'],
            'location' => ['required', 'string', Rule::in($facultyCodes)],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                'unique:'.User::class,
                function (string $attribute, mixed $value, Closure $fail) use ($allowedDomains): void {
                    $domain = Str::after(strtolower((string) $value), '@');

                    if (! in_array($domain, $allowedDomains, true)) {
                        $fail('Email harus menggunakan domain kampus Unsoed (@unsoed.ac.id atau @mhs.unsoed.ac.id).');
                    }
                },
            ],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = User::create([
            'name' => $request->name,
            'nim_nip' => $request->nim_nip,
            'location' => $request->location,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => User::ROLE_STUDENT,
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}
