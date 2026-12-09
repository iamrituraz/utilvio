<div>
    @if(! ($allowance['unlimited'] ?? true))
        <div class="alert {{ ($allowance['allowed'] ?? true) ? 'alert-info' : 'alert-warning' }} border-0 rounded-3 py-2 small mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span>
                    @if(($allowance['mode'] ?? 'daily') === 'per_run')
                        <strong>Free-First Fair Use:</strong> Up to <strong>{{ number_format($allowance['limit']) }}</strong> rows per run.
                    @else
                        <strong>Free-First Fair Use:</strong> Used <strong>{{ $allowance['used'] }}</strong> / {{ $allowance['limit'] }} today ({{ $allowance['remaining'] }} remaining).
                    @endif
                </span>
                <span class="text-body-secondary">
                    100% Free &bull; Resets {{ $allowance['reset_human'] ?? 'daily' }}
                </span>
            </div>
            @if(! empty($allowance['reason']))
                <div class="mt-1 text-body-secondary">{{ $allowance['reason'] }}</div>
            @endif
            @if(! empty($allowance['free_hint']) && ! auth()->check())
                <div class="mt-1">
                    <a href="{{ route('register') }}" class="fw-semibold text-decoration-none">{{ $allowance['free_hint'] }}</a>
                </div>
            @endif
        </div>
    @endif

    @if($errorMessage)
        <div class="alert alert-danger border-0 rounded-3 small mb-4" role="alert">{{ $errorMessage }}</div>
    @endif

    <div class="row g-4 align-items-start">
        {{-- Left Column: Inputs --}}
        <div class="col-lg-6">
            <form wire:submit="execute" class="row g-3">
                @foreach($schema as $field)
                    @php
                        $name = $field['name'];
                        $type = $field['type'] ?? 'text';
                        $col = $field['col'] ?? 6;
                    @endphp
                    <div class="col-md-{{ $col }}">
                        <label class="form-label fw-semibold small" for="input_{{ $name }}">
                            {{ $field['label'] ?? $name }}
                            @if(! empty($field['required'])) <span class="text-danger">*</span> @endif
                        </label>

                        @if($type === 'select')
                            <select id="input_{{ $name }}" wire:model="inputs.{{ $name }}" class="form-select tn-input @error('inputs.'.$name) is-invalid @enderror @error($name) is-invalid @enderror">
                                @foreach($field['options'] ?? [] as $optValue => $optLabel)
                                    <option value="{{ $optValue }}">{{ $optLabel }}</option>
                                @endforeach
                            </select>
                        @elseif($type === 'textarea')
                            <textarea
                                id="input_{{ $name }}"
                                wire:model="inputs.{{ $name }}"
                                rows="{{ $field['rows'] ?? 6 }}"
                                class="form-control tn-input font-monospace small @error('inputs.'.$name) is-invalid @enderror @error($name) is-invalid @enderror"
                                placeholder="{{ $field['placeholder'] ?? '' }}"
                            ></textarea>
                        @elseif($type === 'checkbox')
                            <div class="form-check mt-1">
                                <input id="input_{{ $name }}" type="checkbox" wire:model="inputs.{{ $name }}" class="form-check-input">
                                <label class="form-check-label small" for="input_{{ $name }}">{{ $field['help'] ?? 'Enable' }}</label>
                            </div>
                        @elseif($type === 'range')
                            <div class="d-flex align-items-center gap-2">
                                <input
                                    id="input_{{ $name }}"
                                    type="range"
                                    min="{{ $field['min'] ?? 0 }}"
                                    max="{{ $field['max'] ?? 100 }}"
                                    step="{{ $field['step'] ?? 1 }}"
                                    wire:model.live="inputs.{{ $name }}"
                                    class="form-range"
                                >
                                <span class="badge text-bg-light border">{{ $inputs[$name] ?? ($field['default'] ?? 0) }}</span>
                            </div>
                        @elseif($type === 'file')
                            <input
                                id="input_{{ $name }}"
                                type="file"
                                wire:model="files.{{ $name }}"
                                accept="{{ $field['accept'] ?? '' }}"
                                class="form-control tn-input @error('files.'.$name) is-invalid @enderror @error($name) is-invalid @enderror"
                            >
                        @elseif($type === 'files')
                            <input
                                id="input_{{ $name }}"
                                type="file"
                                multiple
                                wire:model="files.{{ $name }}"
                                accept="{{ $field['accept'] ?? '' }}"
                                class="form-control tn-input @error('files.'.$name) is-invalid @enderror @error($name) is-invalid @enderror"
                            >
                        @else
                            <input
                                id="input_{{ $name }}"
                                type="{{ $type }}"
                                step="{{ $type === 'number' ? 'any' : ($field['step'] ?? 'any') }}"
                                min="{{ $field['min'] ?? '' }}"
                                max="{{ $field['max'] ?? '' }}"
                                wire:model="inputs.{{ $name }}"
                                class="form-control tn-input @error('inputs.'.$name) is-invalid @enderror @error($name) is-invalid @enderror"
                                placeholder="{{ $field['placeholder'] ?? '' }}"
                            >
                        @endif

                        @if(! empty($field['help']) && $type !== 'checkbox')
                            <div class="form-text small">{{ $field['help'] }}</div>
                        @endif
                        @error($name) <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        @error('inputs.'.$name) <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                    </div>
                @endforeach

                <div class="col-12 d-flex flex-wrap gap-2 pt-2 align-items-center">
                    <button type="submit" class="btn btn-tn-primary px-4 flex-grow-1 flex-sm-grow-0" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="execute" class="d-inline-flex align-items-center gap-1">
                            <i data-lucide="calculator" width="16" height="16"></i>
                            Calculate / Run Tool
                        </span>
                        <span wire:loading wire:target="execute">Processing...</span>
                    </button>
                    <button type="button" wire:click="loadExample" class="btn btn-tn-soft d-inline-flex align-items-center gap-1">
                        <i data-lucide="sparkles" width="14" height="14"></i> Load Example
                    </button>
                    <button type="button" wire:click="resetInputs" class="btn btn-tn-soft d-inline-flex align-items-center gap-1">
                        <i data-lucide="rotate-ccw" width="14" height="14"></i> Reset
                    </button>
                    @auth
                        <button type="button" wire:click="toggleFavorite" class="btn {{ $isFavorited ? 'btn-warning' : 'btn-tn-soft' }} ms-auto">
                            <i data-lucide="star" width="15" height="15"></i>
                            {{ $isFavorited ? 'Favorited' : 'Favorite' }}
                        </button>
                    @endauth
                </div>
            </form>
        </div>

        {{-- Right Column: Results Panel --}}
        <div class="col-lg-6">
            <div class="tn-result-panel h-100">
                @if($result)
                    @php
                        $formatted = $result['formatted'] ?? [];
                        $summary = $formatted['summary'] ?? [];
                        $table = $formatted['table'] ?? null;
                        $codeOutput = $formatted['code_output'] ?? null;
                        $notes = $formatted['notes'] ?? [];
                        $warnings = $formatted['warnings'] ?? [];
                        $pricingMeta = $formatted['pricing_meta'] ?? null;
                    @endphp

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3" data-tool-result="true">
                        <div>
                            <h2 class="h6 fw-bold mb-0 d-flex align-items-center gap-2">
                                <span class="text-success"><i data-lucide="check-circle-2" width="18" height="18"></i></span>
                                <span>Result</span>
                            </h2>
                            <span class="small text-body-secondary d-inline-flex align-items-center gap-1">
                                <i data-lucide="clock" width="12" height="12"></i>
                                Computed in {{ $result['execution_time_ms'] ?? 1 }} ms
                            </span>
                        </div>
                        <div class="d-flex flex-wrap gap-1">
                            @if(! empty($codeOutput['content']))
                                <button type="button" class="btn btn-sm btn-tn-soft d-inline-flex align-items-center gap-1" onclick="window.EveryDaysToolUI.copyText(document.getElementById('toolCodeOutput').textContent, this)">
                                    <i data-lucide="copy" width="13" height="13"></i> Copy
                                </button>
                            @else
                                <button type="button" class="btn btn-sm btn-tn-soft d-inline-flex align-items-center gap-1" onclick="window.EveryDaysToolUI.copyText(document.getElementById('toolRawJson').textContent, this)">
                                    <i data-lucide="copy" width="13" height="13"></i> Copy
                                </button>
                            @endif
                            <button type="button" wire:click="exportJson" class="btn btn-sm btn-tn-soft d-inline-flex align-items-center gap-1">
                                <i data-lucide="braces" width="13" height="13"></i> JSON
                            </button>
                            <button type="button" wire:click="exportCsv" class="btn btn-sm btn-tn-soft d-inline-flex align-items-center gap-1">
                                <i data-lucide="table" width="13" height="13"></i> CSV
                            </button>
                            <button type="button" wire:click="exportPdf" class="btn btn-sm btn-tn-soft d-inline-flex align-items-center gap-1">
                                <i data-lucide="file-text" width="13" height="13"></i> PDF
                            </button>
                            @auth
                                <button type="button" wire:click="saveCalculation" class="btn btn-sm btn-tn-primary d-inline-flex align-items-center gap-1">
                                    <i data-lucide="bookmark" width="13" height="13"></i> Save
                                </button>
                            @endauth
                        </div>
                    </div>

                    @if($saveNotice)
                        <div class="alert alert-success py-2 small mb-3 border-0">{{ $saveNotice }}</div>
                    @endif

                    @foreach($warnings as $warning)
                        <div class="alert alert-warning py-2 small mb-2 border-0">{{ $warning }}</div>
                    @endforeach

                    @if(! empty($summary))
                        @php $primarySummary = $summary[0] ?? null; @endphp
                        @if($primarySummary)
                            <div class="tn-result-highlight mb-3">
                                <div class="small text-body-secondary mb-1">{{ $primarySummary['label'] }}</div>
                                <div class="fs-3 fw-bold text-success">{{ $primarySummary['value'] }}</div>
                            </div>
                        @endif

                        @if(count($summary) > 1)
                            <div class="row g-2 mb-3">
                                @foreach(array_slice($summary, 1) as $card)
                                    <div class="col-6">
                                        <div class="p-3 rounded-3 border bg-body h-100">
                                            <div class="small text-body-secondary mb-1">{{ $card['label'] }}</div>
                                            <div class="fs-6 fw-bold text-{{ $card['accent'] ?? 'body' }}">{{ $card['value'] }}</div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    @endif

                    @if(! empty($formatted['chart']))
                        <div class="p-3 rounded-3 border bg-body mb-3" wire:ignore>
                            <canvas id="toolResultChart" height="140"></canvas>
                        </div>
                    @endif

                    @if(! empty($formatted['preview_html']))
                        <div class="mb-3 p-3 rounded-3 border bg-body">
                            <div class="small fw-semibold mb-2">Visual Preview</div>
                            {!! $formatted['preview_html'] !!}
                        </div>
                    @endif

                    @if(! empty($formatted['download_artifact']['filename']))
                        <div class="mb-3">
                            <button type="button" wire:click="downloadArtifact" class="btn btn-success btn-sm d-inline-flex align-items-center gap-1">
                                <i data-lucide="download" width="14" height="14"></i>
                                Download {{ $formatted['download_artifact']['label'] ?? $formatted['download_artifact']['filename'] }}
                            </button>
                        </div>
                    @endif

                    @if(! empty($codeOutput['content']))
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="small fw-semibold d-inline-flex align-items-center gap-1">
                                    <i data-lucide="file-code" width="14" height="14" class="text-primary"></i>
                                    {{ $codeOutput['label'] ?? 'Formatted Output' }}
                                </span>
                                @if(! empty($codeOutput['language']))
                                    <span class="badge text-bg-light border">{{ strtoupper($codeOutput['language']) }}</span>
                                @endif
                            </div>
                            <pre id="toolCodeOutput" class="p-3 rounded-3 border bg-body font-monospace small overflow-auto mb-0" style="max-height: 360px;">{{ $codeOutput['content'] }}</pre>
                        </div>
                    @endif

                    @if(! empty($table['headers']))
                        <div class="mb-3">
                            @if(! empty($table['title']))
                                <h3 class="h6 fw-bold mb-2 d-flex align-items-center gap-1">
                                    <i data-lucide="table" width="15" height="15" class="text-primary"></i>
                                    {{ $table['title'] }}
                                </h3>
                            @endif
                            <div class="table-responsive border rounded-3 bg-body">
                                <table class="table table-sm table-striped align-middle mb-0 small">
                                    <thead>
                                        <tr>
                                            @foreach($table['headers'] as $header)
                                                <th>{{ $header }}</th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($table['rows'] ?? [] as $row)
                                            <tr>
                                                @foreach($row as $cell)
                                                    <td>{{ is_scalar($cell) ? $cell : json_encode($cell) }}</td>
                                                @endforeach
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                    @if(! empty($notes))
                        <div class="alert alert-light border small mb-2">
                            <ul class="mb-0 ps-3">
                                @foreach($notes as $note)
                                    <li>{{ $note }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if(! empty($pricingMeta))
                        <div class="small text-body-secondary border-top pt-2">
                            <strong>Pricing Source:</strong>
                            @if(! empty($pricingMeta['source_url']))
                                <a href="{{ $pricingMeta['source_url'] }}" target="_blank" rel="noopener noreferrer">{{ $pricingMeta['source_name'] ?? $pricingMeta['source_url'] }}</a>
                            @else
                                {{ $pricingMeta['source_name'] ?? 'Verified Pricing Table' }}
                            @endif
                            &bull; Effective: {{ $pricingMeta['effective_date'] ?? 'N/A' }}
                            &bull; Verified: {{ $pricingMeta['verified_at'] ?? 'N/A' }}
                        </div>
                    @endif

                    <pre id="toolRawJson" class="d-none">{{ json_encode($result['data'] ?? [], JSON_PRETTY_PRINT) }}</pre>
                @else
                    <div class="text-center py-4 px-3">
                        <img src="{{ asset('assets/images/workspace-preview.svg') }}" alt="Every Days Tool interactive workspace and live chart preview" width="240" height="140" class="mx-auto mb-3 rounded-3 border shadow-xs tn-visual-float d-block">
                        <div class="tn-icon-tile tn-tint-blue mx-auto mb-3" style="width: 48px; height: 48px; border-radius: 14px;">
                            <i data-lucide="sparkles" width="22" height="22"></i>
                        </div>
                        <h2 class="h6 fw-bold mb-1">Ready for Your Input</h2>
                        <p class="small text-body-secondary mb-3">
                            Enter your values on the left and click <strong>Calculate / Run Tool</strong> to see instant results, charts, and export options.
                        </p>
                        <button type="button" wire:click="loadExample" class="btn btn-tn-soft btn-sm d-inline-flex align-items-center gap-1">
                            <i data-lucide="play" width="14" height="14"></i> Try Sample Example
                        </button>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

@script
<script>
    let toolChartInstance = null;
    $wire.on('tool-chart-updated', (event) => {
        const cfg = event.chart;
        setTimeout(() => {
            const canvas = document.getElementById('toolResultChart');
            if (!canvas || !window.Chart || !cfg) return;
            if (toolChartInstance) {
                toolChartInstance.destroy();
            }
            toolChartInstance = new Chart(canvas, {
                type: cfg.type || 'bar',
                data: {
                    labels: cfg.labels || [],
                    datasets: cfg.datasets || []
                },
                options: {
                    responsive: true,
                    plugins: { legend: { position: 'bottom' } }
                }
            });
        }, 50);
    });
</script>
@endscript
