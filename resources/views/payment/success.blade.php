@extends('layouts.app')

@section('title', 'পেমেন্ট সফল')

@php
    // Passed by PaymentController: $refid, $attempt, $applicant, $invoice (null until reconciled), $reconciled
    $itemLabels = [
        'application_fee' => 'আবেদন ফি', 'yearly_fee' => 'বার্ষিক ফি', 'security_fee' => 'নিরাপত্তা ফি',
        'tax' => 'ভ্যাট/কর', 'security_refund' => 'নিরাপত্তা ফি ফেরত', 'yearly_fee_refund' => 'বার্ষিক ফি ফেরত',
    ];
    $paymentLabels = [
        'application_fee' => 'আবেদন ফি',
        'license_fee'     => 'লাইসেন্স ফি (বার্ষিক ফি, নিরাপত্তা ফি ও ভ্যাট)',
        'fee_refund'      => 'ফি ফেরত',
    ];
    $typeLabel = $paymentLabels[$attempt->payment_type] ?? 'পেমেন্ট';
@endphp

@section('content')
<div class="container py-5">
    <section class="app-card mx-auto text-center" style="max-width:640px">
        <div class="card-pad py-5">

            <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3"
                 style="width:84px;height:84px;background:#E6F2EB;color:#0A5C36">
                <svg class="ic" style="width:44px;height:44px"><use href="#i-check-circle" /></svg>
            </div>

            <h3 class="mb-2" style="color:#0A5C36">পেমেন্ট সফল হয়েছে!</h3>
            <p class="text-muted mb-4">আপনার {{ $typeLabel }} সফলভাবে গ্রহণ করা হয়েছে।</p>

            <div class="d-flex flex-column flex-sm-row justify-content-center gap-2">
                @if ($reconciled && $invoice)
                    <a href="{{ route('applicant.receipt', ['app_id' => $applicant->id]) }}" target="_blank" class="btn btn-green">
                        <svg class="ic"><use href="#i-download" /></svg>রসিদ প্রিন্ট করুন
                    </a>
                @endif
                <a href="{{ route('home') }}" class="btn btn-outline-green">
                    <svg class="ic"><use href="#i-home" /></svg>হোম পেজ
                </a>
                <a href="{{ route('applicant.status') }}" class="btn btn-outline-green">
                    <svg class="ic"><use href="#i-search" /></svg>আবেদনের অবস্থা দেখুন
                </a>
            </div>

            @unless ($reconciled && $invoice)
                <p class="text-muted small mt-3 mb-0">
                    রসিদ তৈরি হচ্ছে। কিছুক্ষণ পর <a href="{{ route('applicant.status') }}">আবেদনের অবস্থা</a> পেজ থেকে রসিদ নিন।
                    অনুগ্রহ করে পুনরায় পেমেন্ট করবেন না।
                </p>
            @endunless

        </div>
    </section>
</div>
@endsection