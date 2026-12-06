@extends('layouts.payment')

@section('content')

@php
    $rejectReasons = [
        'Insufficient wallet balance for this booking' => 'ยอด Wallet ไม่เพียงพอสำหรับการจองนี้',
        'Agent account not found' => 'ไม่พบบัญชีเอเจนต์',
        'Credit limit exceeded for this booking' => 'วงเงินเครดิตไม่เพียงพอสำหรับการจองนี้',
    ];
    $rejectReason = $booking['reject_reason'] ?? null;
    $rejectReasonTh = $rejectReasons[$rejectReason] ?? ($rejectReason ?: 'ไม่สามารถดำเนินการชำระเงินได้ในขณะนี้');
@endphp

<style>
    .reject-icon-wrap {
        width: 5rem;
        height: 5rem;
        border-radius: 1.25rem;
        background: rgba(220, 53, 69, 0.12);
        color: #dc3545;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 2.25rem;
    }

    .reject-detail-box {
        background: #f8f9fa;
        border-radius: 0.75rem;
        padding: 1rem 1.25rem;
    }
</style>

<div class="row justify-content-center py-4">
    <div class="col-12 col-lg-7 col-xl-6">
        <div class="card border-0 shadow-sm rounded-3 overflow-hidden">
            <div class="card-body px-4 py-5 text-center">
                <div class="reject-icon-wrap mb-3">
                    <i class="bi bi-x-circle"></i>
                </div>

                <h2 class="text-danger mb-2">ไม่สามารถชำระเงินได้</h2>
                <p class="text-muted mb-4">
                    การชำระเงินถูกปฏิเสธ กรุณาตรวจสอบรายละเอียดด้านล่าง<br>
                    หรือติดต่อเจ้าหน้าที่เพื่อขอความช่วยเหลือ
                </p>

                <div class="reject-detail-box text-start mb-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <span class="text-muted small d-block">เลขที่ใบแจ้งหนี้ (Invoice No.)</span>
                            <div class="fw-semibold">{{ $booking['invoiceno'] ?? '-' }}</div>
                        </div>
                        <div class="col-12">
                            <hr class="my-0">
                        </div>
                        <div class="col-12">
                            <span class="text-muted small d-block">สาเหตุ</span>
                            <div class="fw-semibold text-danger">{{ $rejectReasonTh }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection
