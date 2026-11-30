@extends('layouts.app')

@section('title', 'পেমেন্ট সফল')

@php
    // Passed by PaymentController: $refid, $attempt (gateway_payment_attempts row), $applicant, $invoice (null until reconciled), $reconciled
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
    $paidAt = $invoice?->payment_date ?? ($attempt->verified_at ? \Carbon\Carbon::parse($attempt->verified_at) : null);
@endphp

@section('content')
<style>
    @media print {
        header, footer, nav, .btn, .page-banner, .no-print { display: none !important; }
        body { background: #fff !important; }
        .app-card { box-shadow: none !important; border: 1px solid #ddd !important; break-inside: avoid; }
    }
</style>

<div class="page-banner no-print">
    <div class="container">
        <h2>পেমেন্টের ফলাফল</h2>
        <p>Payment Result</p>
    </div>
</div>

<div class="container py-4 py-md-5">

    {{-- Big success message --}}
    <section class="app-card mb-4 text-center">
        <div class="card-pad py-5">
            <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3"
                 style="width:84px;height:84px;background:#E6F2EB;color:#0A5C36">
                <svg class="ic" style="width:44px;height:44px"><use href="#i-check-circle" /></svg>
            </div>
            <h3 class="mb-2" style="color:#0A5C36">পেমেন্ট সফল হয়েছে!</h3>
            <p class="text-muted mb-2">আপনার {{ $typeLabel }} সফলভাবে গ্রহণ ও যাচাই করা হয়েছে।</p>

            @if ($reconciled && $invoice)
                <span class="badge-approved"><svg class="ic"><use href="#i-check-circle" /></svg>
                    রসিদ তৈরি হয়েছে</span>
            @else
                <div class="alert alert-info text-start mt-3 mb-0" role="status">
                    আপনার পেমেন্ট গ্রহণ করা হয়েছে, রসিদ তৈরি হচ্ছে। অনুগ্রহ করে <strong>পুনরায় পেমেন্ট করবেন না</strong>।
                    কিছুক্ষণ পর <a href="{{ route('applicant.status') }}">আবেদনের অবস্থা</a> পেজে NID বা মোবাইল নম্বর দিয়ে রসিদ দেখুন।
                </div>
            @endif
        </div>
    </section>

    {{-- Payment information --}}
    <section class="app-card mb-4">
        <div class="card-head">
            <div class="icon-chip"><svg class="ic"><use href="#i-receipt" /></svg></div>
            <div><h3>পেমেন্টের তথ্য</h3><span class="en-sub">Payment Information</span></div>
        </div>
        <div class="card-pad">
            <div class="row g-3">
                <div class="col-6 col-md-4 info-item">
                    <p class="k">ইনভয়েস নম্বর</p>
                    <p class="v en">{{ $invoice?->invoice_no ?? 'প্রস্তুত হচ্ছে' }}</p>
                </div>
                <div class="col-6 col-md-4 info-item">
                    <p class="k">পেমেন্টের ধরন</p>
                    <p class="v">{{ $typeLabel }}</p>
                </div>
                <div class="col-6 col-md-4 info-item">
                    <p class="k">তারিখ</p>
                    <p class="v">{{ $paidAt?->format('d-m-Y h:i A') ?? '—' }}</p>
                </div>
                <div class="col-6 col-md-4 info-item">
                    <p class="k">পরিশোধিত টাকা</p>
                    <p class="v en" style="color:#0A5C36;font-weight:700">৳ {{ number_format((float) $attempt->amount, 2) }}</p>
                </div>
                <div class="col-6 col-md-4 info-item">
                    <p class="k">পেমেন্ট মাধ্যম</p>
                    <p class="v">JanataPay</p>
                </div>
                <div class="col-6 col-md-4 info-item">
                    <p class="k">অবস্থা</p>
                    <p class="v"><span class="badge-approved"><svg class="ic"><use href="#i-check-circle" /></svg>সফল ও যাচাইকৃত</span></p>
                </div>
                <div class="col-12 col-md-6 info-item">
                    <p class="k">JanataPay Transaction ID</p>
                    <p class="v en">{{ $attempt->ft_number ?? '—' }}</p>
                </div>
                <div class="col-12 col-md-6 info-item">
                    <p class="k">Reference ID</p>
                    <p class="v en">{{ $refid }}</p>
                </div>
            </div>

            {{-- Fee breakdown (only after the invoice exists) --}}
            @if ($invoice && $invoice->items->isNotEmpty())
                <div class="table-responsive mt-4">
                    <table class="table table-bordered align-middle mb-0">
                        <thead>
                            <tr><th>বিবরণ</th><th class="text-end">টাকা (BDT)</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($invoice->items as $item)
                                <tr>
                                    <td>{{ $feeLabels[$item->fee_type] ?? $item->fee_type }}</td>
                                    <td class="text-end en">{{ number_format((float) $item->amount, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <th class="text-end">সর্বমোট</th>
                                <th class="text-end en">{{ number_format((float) $invoice->total_amount, 2) }}</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </div>
    </section>

    {{-- Applicant information --}}
    @if ($applicant)
        <section class="app-card mb-4">
            <div class="card-head">
                <div class="icon-chip"><svg class="ic"><use href="#i-user" /></svg></div>
                <div><h3>আবেদনকারীর তথ্য</h3><span class="en-sub">Applicant</span></div>
            </div>
            <div class="card-pad">
                <div class="row g-3">
                    <div class="col-6 col-md-3 info-item"><p class="k">আবেদনকারীর নাম</p><p class="v">{{ $applicant->applicant_name }}</p></div>
                    <div class="col-6 col-md-3 info-item"><p class="k">পিতা/স্বামীর নাম</p><p class="v">{{ $applicant->guardian_name }}</p></div>
                    <div class="col-6 col-md-3 info-item"><p class="k">NID</p><p class="v en">{{ $applicant->nid_no }}</p></div>
                    <div class="col-6 col-md-3 info-item"><p class="k">মোবাইল</p><p class="v en">{{ $applicant->phone }}</p></div>
                    <div class="col-6 col-md-3 info-item"><p class="k">আবেদন নম্বর</p><p class="v en">{{ $applicant->application_number ?? '—' }}</p></div>
                    <div class="col-6 col-md-3 info-item"><p class="k">রুট</p><p class="v">{{ $applicant->area?->area_name ?? '—' }}</p></div>
                    <div class="col-6 col-md-3 info-item"><p class="k">ক্যাটাগরি</p><p class="v">{{ $applicant->category?->category_name ?? '—' }}</p></div>
                </div>
            </div>
        </section>
    @endif

    <div class="d-flex flex-wrap justify-content-center gap-2 mb-4 no-print">
        <button type="button" onclick="window.print()" class="btn btn-green">
            <svg class="ic"><use href="#i-download" /></svg>রসিদ প্রিন্ট করুন
        </button>
        <a href="{{ route('applicant.status') }}" class="btn btn-outline-green">
            <svg class="ic"><use href="#i-search" /></svg>আবেদনের অবস্থা দেখুন
        </a>
        <a href="{{ route('home') }}" class="btn btn-outline-green">
            <svg class="ic"><use href="#i-home" /></svg>হোম পেজ
        </a>
    </div>
</div>
@endsection
