@extends('layouts.app')

@section('content')
    <div style="display: flex; justify-content: center; align-items: center; min-height: 80vh;">
        <div class="glass-card fade-in" style="width: 100%; max-width: 400px;">
            <div style="text-align: center; margin-bottom: 2rem;">
                <h1 style="font-size: 2rem; margin-bottom: 0.5rem;">GACE Validator</h1>
                <p style="color: #94a3b8;">Restricted Access System</p>
            </div>

            <form method="POST" action="{{ route('login') }}">
                @csrf

                <div>
                    <label for="email">Usuário</label>
                    <input id="email" type="text" name="email" required autofocus>
                    @error('email')
                        <div style="color: var(--error); margin-top: -1rem; margin-bottom: 1rem; font-size: 0.875rem;">
                            {{ $message }}
                        </div>
                    @enderror
                </div>

                <div>
                    <label for="password">Senha</label>
                    <input id="password" type="password" name="password" required>
                    @error('password')
                        <div style="color: var(--error); margin-top: -1rem; margin-bottom: 1rem; font-size: 0.875rem;">
                            {{ $message }}
                        </div>
                    @enderror
                </div>

                <button type="submit" class="btn" style="width: 100%;">
                    Entrar
                </button>
            </form>
        </div>
    </div>
@endsection