@extends('layouts.app')

@section('content')
    <div class="glass-card fade-in">
        <h1>Dashboard</h1>
        <p>You are logged in as <strong>{{ Auth::user()->name }}</strong>.</p>

        <div
            style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 2rem; margin-top: 3rem;">
            <!-- Main Action: Menu Reconciler -->
            <div class="glass-card" style="background: rgba(37, 99, 235, 0.05);">
                <h3>Menu Reconciler</h3>
                <p style="color: var(--text-color); margin-bottom: 2rem;">Validar JSON, comparar com bancos de dados e gerar
                    scripts de correção (3 Colunas).</p>
                <a href="{{ route('editor.index') }}" class="btn">Abrir Editor Universal</a>
            </div>

            <!-- Optional: separate card if needed, currently redundant -->
        </div>
    </div>
@endsection