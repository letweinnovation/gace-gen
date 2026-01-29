@extends('layouts.app')

@section('content')
    <div class="glass-card fade-in">
        <div class="header">
            <h1>Validation Results</h1>
            <div style="display: flex; gap: 1rem; align-items: center;">
                @if (count($discrepancies) > 0)
                    <span
                        style="background: var(--error); color: white; padding: 0.5rem 1rem; border-radius: 20px; font-weight: 600;">{{ count($discrepancies) }}
                        Issues Found</span>
                @else
                    <span
                        style="background: #10b981; color: white; padding: 0.5rem 1rem; border-radius: 20px; font-weight: 600;">No
                        Issues Found</span>
                @endif
                <a href="{{ route('validation.index') }}" class="btn btn-secondary">Check Another</a>
            </div>
        </div>

        @if (count($discrepancies) === 0)
            <div style="text-align: center; padding: 4rem;">
                <div style="font-size: 5rem; margin-bottom: 2rem;">✅</div>
                <h2 style="font-size: 2rem; margin-bottom: 1rem;">Everything Matches!</h2>
                <p style="color: #94a3b8; font-size: 1.1rem; max-width: 600px; margin: 0 auto;">The provided JSON configuration
                    aligns perfectly with the current state of <strong>Gradegace</strong> permissions and
                    <strong>GTIWMS</strong> menu items.</p>
            </div>
        @else
            <div style="display: grid; gap: 1rem;">
                @foreach ($discrepancies as $issue)
                    <div
                        style="background: rgba(255, 255, 255, 0.03); padding: 1.5rem; border-radius: 12px; border: 1px solid rgba(255,255,255,0.05); border-left: 4px solid {{ ($issue['status'] ?? '') === 'critical' ? '#ef4444' : '#f59e0b' }};">
                        <div style="display: flex; gap: 1rem;">
                            <div style="font-size: 1.5rem; padding-top: 0.2rem;">
                                {{ ($issue['status'] ?? '') === 'critical' ? '🚫' : '⚠️' }}
                            </div>
                            <div style="flex: 1;">
                                <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                                    <h3 style="margin: 0; font-size: 1.1rem; color: #f1f5f9;">{{ $issue['source'] }} Discrepancy
                                    </h3>
                                    <span
                                        style="text-transform: uppercase; font-size: 0.75rem; font-weight: 700; color: {{ ($issue['status'] ?? '') === 'critical' ? '#ef4444' : '#f59e0b' }}; letter-spacing: 0.05em;">{{ $issue['status'] ?? 'Warning' }}</span>
                                </div>
                                <p style="margin: 0; color: #cbd5e1; line-height: 1.5;">{{ $issue['message'] }}</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <div style="margin-top: 3rem; border-top: 1px solid var(--glass-border); padding-top: 2rem;">
            <h3>Original JSON Payload</h3>
            <pre
                style="background: rgba(0,0,0,0.3); padding: 1.5rem; border-radius: 12px; overflow-x: auto; color: #94a3b8; font-size: 0.85rem;">{{ json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
        </div>
    </div>
@endsection