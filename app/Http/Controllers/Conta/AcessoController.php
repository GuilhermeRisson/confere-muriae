<?php

namespace App\Http\Controllers\Conta;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Criar conta, entrar e sair. Só para vendedores: analista entra pelo /painel. */
class AcessoController extends Controller
{
    public function formularioCriarConta(): View
    {
        return view('auth.criar-conta');
    }

    public function criarConta(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()],
            'aceite' => ['accepted'],
        ], [
            'aceite.accepted' => 'Você precisa concordar para continuar.',
        ]);

        $usuario = User::create([
            'name' => $dados['name'],
            'email' => $dados['email'],
            'password' => $dados['password'],
        ]);

        Auth::login($usuario);
        $request->session()->regenerate();

        return redirect()->route('conta.inicio');
    }

    public function formularioEntrar(): View
    {
        return view('auth.entrar');
    }

    public function entrar(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        // 5 tentativas por minuto para cada e-mail + IP.
        $chave = 'entrar:'.Str::lower($dados['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($chave, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Muitas tentativas. Espere '.RateLimiter::availableIn($chave).' segundos.',
            ]);
        }

        if (! Auth::attempt($dados, $request->boolean('lembrar'))) {
            RateLimiter::hit($chave, 60);

            // Mesma mensagem para e-mail inexistente e senha errada:
            // não dá para descobrir quem tem conta.
            throw ValidationException::withMessages(['email' => 'E-mail ou senha incorretos.']);
        }

        RateLimiter::clear($chave);
        $request->session()->regenerate();

        if ($request->user()->eAnalista()) {
            return redirect('/painel');
        }

        return redirect()->intended(route('conta.inicio'));
    }

    public function sair(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('inicio');
    }
}
