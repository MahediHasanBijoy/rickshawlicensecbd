@extends('layouts.app')

@section('content')

            <section class="hero">
                <div class="container">
                    <div class="row align-items-center g-4">
                        <div class="col-lg-7">
                            <span class="hero-chip"><svg class="ic">
                                    <use href="#i-badge" />
                                </svg>রিকশা লাইসেন্স ব্যবস্থাপনা সিস্টেম</span>
                            <!-- <h1>রিক্সা লাইসেন্সের জন্য<br>অনলাইনে আবেদন করুন</h1> -->
                             <h1 class="d-flex align-items-center gap-3">
                                <img src="{{ asset('images/logo.png') }}" alt="ঢাকা ক্যান্টনমেন্ট বোর্ড"
                                    style="height: 2.5em; width: auto; flex-shrink: 0;">
                                <span>রিক্সা লাইসেন্সের জন্য<br>অনলাইনে আবেদন করুন</span>
                            </h1>
                            <p class="lead">ঢাকা ক্যান্টনমেন্ট এলাকায় রিক্সা লাইসেন্সের আবেদন, অবস্থা যাচাই এবং ফি
                                প্রদান এখন এক জায়গায়।</p>
                        </div>
                        <div class="col-lg-5 col-xl-4 ms-lg-auto">
                            <div class="deadline-card">
                                <span class="lbl"><svg class="ic">
                                        <use href="#i-calendar" />
                                    </svg>আবেদনের শেষ তারিখ</span>
                                <div class="date">
                                    {{ bn_number(date('d-m-Y', strtotime($app_setting->app_expire_date))) }}</div>
                                <div class="bar" role="img" aria-label="সময় প্রায় শেষ"><span></span></div>
                                <div class="note">সময় প্রায় শেষ, দ্রুত আবেদন করুন</div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
            @php
                $applicationEnabled = $app_setting->app_expire_date
                    && now()->startOfDay()->lessThanOrEqualTo(
                        \Carbon\Carbon::parse($app_setting->app_expire_date)->startOfDay()
                    );
            @endphp
            <!-- The two main buttons -->
            <div class="container cta-wrap">
                <div class="row g-3">
                    <div class="col-md-6">
                    @if ($applicationEnabled)
                        <a href="{{ route('applicant.create') }}" class="cta cta-apply">
                    @else
                        <a href="javascript:void(0)"
                            class="cta cta-apply disabled"
                            style="opacity: 0.5; cursor: not-allowed; pointer-events: none;">
                    @endif

                        <span class="cta-icon">
                            <svg class="ic ic-lg">
                                <use href="#i-file" />
                            </svg>
                        </span>

                        <span>
                            <span class="cta-title">নতুন আবেদন করুন</span>
                            <span class="cta-sub">
                                @if ($applicationEnabled)
                                    ফরম পূরণ করুন ও {{ \App\Helpers\Helper::en2bn($app_setting->application_fee ?? 0) }}/- টাকা আবেদন ফি দিন
                                @else
                                    আবেদনের সময়সীমা এখনো শুরু হয়নি অথবা শেষ হয়েছে
                                @endif
                            </span>
                        </span>

                        <svg class="ic cta-arrow">
                            <use href="#i-arrow" />
                        </svg>
                    </a>
                </div>
                    <div class="col-md-6">
                        <a href="{{ route('applicant.status') }}" class="cta cta-status">
                            <span class="cta-icon"><svg class="ic ic-lg">
                                    <use href="#i-search" />
                                </svg></span>
                            <span>
                                <span class="cta-title">আবেদনের অবস্থা ও ফি প্রদান</span>
                                <span class="cta-sub">NID ও মোবাইল নম্বর দিয়ে অবস্থা দেখুন</span>
                            </span>
                            <svg class="ic cta-arrow">
                                <use href="#i-arrow" />
                            </svg>
                        </a>
                    </div>
                </div>
            </div>

            <main class="container py-5">

                <!-- Steps -->
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="step-card">
                            <div class="step-num">১</div>
                            <h3>আবেদন করুন</h3>
                            <p>ফরম পূরণ করে ডকুমেন্ট দিন এবং {{ \App\Helpers\Helper::en2bn($app_setting->application_fee) ?? 0 }}/- টাকা আবেদন ফি অনলাইনে পরিশোধ করুন।</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="step-card">
                            <div class="step-num">২</div>
                            <h3>অনুমোদন</h3>
                            <p>আবেদন যাচাইয়ের পর অবস্থা অনুসন্ধান পাতায় অনুমোদনের তথ্য দেখুন।</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="step-card">
                            <div class="step-num">৩</div>
                            <h3>বার্ষিক ফি প্রদান</h3>
                            <p>অনুমোদিত হলে বার্ষিক লাইসেন্স ফি পরিশোধ করে রশিদ ডাউনলোড করুন।</p>
                        </div>
                    </div>
                </div>

                <!-- Fee tiles -->
                <div class="row g-3 mb-5">
                    <div class="col-6 col-lg-3">
                        <div class="tile gold">
                            <div class="k">আবেদন ফি</div>
                            <div class="v">{{ \App\Helpers\Helper::en2bn($app_setting->application_fee) ?? 0 }}/-</div>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="tile green">
                            <div class="k">বার্ষিক ফি</div>
                            <div class="v">{{ \App\Helpers\Helper::en2bn($app_setting->yearly_fee) ?? 0 }}/-</div>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="tile green">
                            <div class="k">ভ্যাট</div>
                            <div class="v">{{ \App\Helpers\Helper::en2bn(intval($app_setting->tax_percent)) ?? 0 }}%</div>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="tile green">
                            <div class="k">নিরাপত্তা ফি</div>
                            <div class="v"><div class="v">{{ \App\Helpers\Helper::en2bn($app_setting->security_fee) ?? 0 }}/-</div>
                        </div>
                    </div>
                </div>

                <!-- Rules -->
                <h2 class="sec-title">আবেদনের নির্দেশনা</h2>
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="rule-card"><span class="rule-badge"><svg class="ic">
                                    <use href="#i-user" />
                                </svg><small>১</small></span>
                            <p>একজন ব্যক্তি একের অধিক কোটায় আবেদন করতে পারেবেন না। আবেদনকারী ঢাকা সিটি কর্পোরেশন বা ঢাকা ক্যান্টনমেন্ট বোর্ডের আওতাধীন এলাকার বসবাসকারী হতে হবে। প্রমানক হিসাবে সংশ্লিষ্ট এলাকার <Strong>নাগরিকত্ব সনদ/বাসা ভাড়ার চুক্তিপত্র/বাড়ীর মালিকের প্রত্যায়ন, নিজ নামে বাড়ী/ফ্ল্যাট হলে গ্যাস, পানি বা বিদ্যুৎ বিল</Strong> এর কপি সংযুক্ত করতে।</p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="rule-card"><span class="rule-badge"><svg class="ic">
                                    <use href="#i-cash" />
                                </svg><small>২</small></span>
                            <p>সকল কোটায় আবেদনের ক্ষেত্রে কোটার প্রমানক সংযুক্ত করতে হবে।</p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="rule-card"><span class="rule-badge"><svg class="ic">
                                    <use href="#i-percent" />
                                </svg><small>৩</small></span>
                            <p><strong>আবেদন ফি বাবদ ২০০/- টাকা</strong> অনলাইন পেমেন্টের মাধ্যমে পরিশোধ করে  রিক্সার লাইসেন্স এর জন্য আবেদন করা যাবে। 
                                আপনার দাখিলকৃত আবেদন সম্পর্কে আবেদনের লিংকে এনআইডি অথবা মোবাইল এর মাধ্যমে আবদনের অবস্থা জানতে পারবেন।</p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="rule-card"><span class="rule-badge"><svg class="ic">
                                    <use href="#i-alert" />
                                </svg><small>৪</small></span>
                            <p>আবেদন মনোনিত হলে লাইসেন্স ফি বাবদ <strong>প্রতিদিন ২০ (বিশ)</strong> টাকা হারে <strong>0১ বছরের</strong> জন্য <strong>৭,৩০০/- টাকা</strong> এবং উক্ত টাকার উপর <strong>১৫% ভ্যাট বাবদ ১০৯৫/-,  ১০% আয়কর বাবদ ৭৩০/- টাকা</strong> এবং প্রতিটি লাইসেন্স এর জন্য <strong>জামানত বাবদ ৩,০০০/-টাকাসহ মোট ১২,১২৫/- টাকা</strong> অনলাইনের মাধ্যমে পরিশোধ করতে হবে।
                                 (৩,০০০/-টাকা জামানত এর মধ্যে ২,০০০/- টাকা ফেরতযোগ্য এবং রিক্সা মনিটরিং ব্যবস্থাপনা ফি বাবদ ১,০০০/-টাকা অফেরতযোগ্য)</p>
                        </div>
                    </div>
                    <!-- <div class="col-md-6">
                        <div class="rule-card"><span class="rule-badge"><svg class="ic">
                                    <use href="#i-pin" />
                                </svg><small>৫</small></span>
                            <p>আবেদনকারী ঢাকা সিটিকর্পোরেশন বা ঢাকা ক্যান্টনমেন্ট বোর্ডের আওতাধীন এলাকায় বসবাসকারী হতে
                                হবে। প্রমানক হিসেবে সংশ্লিষ্ট এলাকার <strong>নাগরিক সনদপত্র</strong> দাখিল করতে হবে।</p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="rule-card"><span class="rule-badge"><svg class="ic">
                                    <use href="#i-paperclip" />
                                </svg><small>৬</small></span>
                            <p>সকল কোটার আবেদনের ক্ষেত্রে <strong>কোটার প্রমানক</strong> সংযুক্ত করতে হবে।</p>
                        </div>
                    </div> -->
                    <div class="col-12">
                        <div class="rule-card"><span class="rule-badge"><svg class="ic">
                                    <use href="#i-printer" />
                                </svg><small>৫</small></span>
                            <p>রিক্সা লাইসেন্স বিক্রয় যোগ্য নয়,ভাড়া প্রদানের বিষয়ে ইজারা প্রাপ্ত ব্যক্তি দায়বদ্ধ থাকবেন। ইজারা গ্রহীতাকে অবশ্যই ক্যান্টনমেন্ট বোর্ডের নীতি মালা মেনে চলতে হবে </p>
                        </div>
                    </div>
                </div>
            </main>
@endsection
