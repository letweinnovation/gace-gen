@extends('layouts.app')

@section('content')
    <div class="glass-card fade-in">
        <div class="header" style="border-bottom: none; margin-bottom: 1rem;">
            <h1>JSON Validation</h1>
            <a href="{{ route('dashboard') }}" class="btn btn-secondary">Back to Dashboard</a>
        </div>

        @if ($errors->any())
            <div
                style="background: rgba(239, 68, 68, 0.2); border: 1px solid var(--error); padding: 1rem; border-radius: 12px; margin-bottom: 2rem;">
                <ul style="margin: 0; padding-left: 1.5rem; color: #fca5a5;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('validation.check') }}" method="POST">
            @csrf

            <div style="margin-bottom: 2rem;">
                <label for="json_content">Paste Configuration JSON</label>
                <textarea name="json_content" id="json_content" rows="20"
                    placeholder='{ "codigo": "GTI_PLUG", "recursos": [...] }'
                    style="font-family: 'Fira Code', monospace; font-size: 0.9rem; line-height: 1.5;">{{ old('json_content') }}</textarea>
                <p style="font-size: 0.9rem; color: #94a3b8;">Paste the full JSON object containing "recursos" and "perfis".
                </p>
            </div>

            <div style="display: flex; gap: 1rem;">
                <button type="submit" class="btn">Validate Configuration</button>
                <button type="button" class="btn btn-secondary"
                    onclick="document.getElementById('json_content').value = ''">Clear</button>
            </div>
        </form>
    </div>
@endsection