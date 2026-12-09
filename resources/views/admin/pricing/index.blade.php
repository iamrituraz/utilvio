@extends('layouts.admin')

@section('title', 'Provider Pricing Tables')

@section('content')
<div class="mb-4">
    <h1 class="h3 fw-bold mb-1">Verified Provider Pricing Tables</h1>
    <p class="text-body-secondary small mb-0">Keep AI LLM &amp; embedding rates accurate with explicit effective dates and verification timestamps.</p>
</div>

<div class="tn-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>Provider / Model</th>
                    <th>Type</th>
                    <th>Input ($/1M)</th>
                    <th>Output ($/1M)</th>
                    <th>Effective Date</th>
                    <th>Last Verified</th>
                    <th class="text-end">Verify &amp; Save</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rates as $rate)
                    <tr>
                        <form method="POST" action="{{ route('admin.pricing.verify', $rate) }}">
                            @csrf
                            <td>
                                <div class="fw-semibold">{{ $rate->provider }} &mdash; {{ $rate->model_or_tier }}</div>
                                @if($rate->source)
                                    <a href="{{ $rate->source->source_url }}" target="_blank" rel="noopener" class="text-body-secondary">Source &rarr;</a>
                                @endif
                            </td>
                            <td><span class="badge text-bg-light border">{{ $rate->service_type }}</span></td>
                            <td><input type="number" step="0.0001" name="input_cost_per_unit" value="{{ $rate->input_cost_per_unit }}" class="form-control form-control-sm" style="width:110px;"></td>
                            <td><input type="number" step="0.0001" name="output_cost_per_unit" value="{{ $rate->output_cost_per_unit }}" class="form-control form-control-sm" style="width:110px;"></td>
                            <td><input type="date" name="effective_date" value="{{ $rate->effective_date?->toDateString() }}" class="form-control form-control-sm" style="width:140px;"></td>
                            <td class="text-body-secondary">{{ $rate->verified_at?->format('Y-m-d') ?? 'Never' }}</td>
                            <td class="text-end"><button type="submit" class="btn btn-sm btn-outline-primary">Verify</button></td>
                        </form>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $rates->links() }}</div>
@endsection
