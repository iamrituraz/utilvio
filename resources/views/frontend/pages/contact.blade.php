@extends('layouts.app')

@section('content')
<div class="container py-4 py-md-5">
    <x-breadcrumb :items="[['name' => 'Contact']]" />
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="tn-card p-4 p-md-5">
                <div class="d-flex align-items-center gap-3 mb-2">
                    <span class="tn-icon-tile tn-tint-blue" style="width: 42px; height: 42px; border-radius: 11px;">
                        <i data-lucide="mail" width="20" height="20"></i>
                    </span>
                    <h1 class="h3 fw-bold mb-0">Contact Us</h1>
                </div>
                <p class="text-body-secondary small mb-4">Report a calculation edge case, suggest a tool, or reach out about partnerships.</p>

                <form method="POST" action="{{ route('pages.contact.submit') }}" class="row g-3">
                    @csrf
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="contact_name">Name</label>
                        <input id="contact_name" type="text" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required>
                        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="contact_email">Email</label>
                        <input id="contact_email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required>
                        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold" for="contact_subject">Subject</label>
                        <input id="contact_subject" type="text" name="subject" value="{{ old('subject') }}" class="form-control @error('subject') is-invalid @enderror" required>
                        @error('subject') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold" for="contact_message">Message</label>
                        <textarea id="contact_message" name="message" rows="5" class="form-control @error('message') is-invalid @enderror" required>{{ old('message') }}</textarea>
                        @error('message') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-tn-primary d-inline-flex align-items-center gap-2">
                            <i data-lucide="send" width="15" height="15"></i> Send Message
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
