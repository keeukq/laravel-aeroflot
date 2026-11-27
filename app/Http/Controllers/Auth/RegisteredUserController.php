<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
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
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'regex:/\A[a-z][a-z0-9_-]{2,31}\z/', 'unique:'.User::class],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ], [
            'required' => 'Заполните поле «:attribute».',
            'username.regex' => 'Имя пользователя должно начинаться с латинской буквы. Используйте 3–32 символа: строчные латинские буквы, цифры, дефис и подчёркивание.',
            'username.unique' => 'Это имя пользователя уже занято.',
            'email.unique' => 'Этот адрес уже зарегистрирован.',
            'email.email' => 'Укажите корректный адрес электронной почты.',
            'email.lowercase' => 'Укажите адрес строчными буквами.',
            'password.confirmed' => 'Пароли не совпадают.',
            'password.min' => 'Введите не меньше :min символов.',
        ], [
            'name' => 'Имя',
            'username' => 'Имя пользователя',
            'email' => 'Электронная почта',
            'password' => 'Пароль',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect()->route('planes.index');
    }
}
