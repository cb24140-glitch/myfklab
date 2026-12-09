@props(['tone' => null, 'status' => null])

@use('App\Models\BorrowingVerification')
@use('App\Models\User')
@use('App\Services\Module1\EquipmentAvailability')

@php
    // Approved status values map to tones; other text can pass an explicit tone.
    $tone ??= match ($status) {
        User::STATUS_APPROVED, BorrowingVerification::STATUS_APPROVED, EquipmentAvailability::AVAILABLE => 'ok',
        User::STATUS_PENDING, BorrowingVerification::STATUS_PENDING, EquipmentAvailability::ON_LOAN => 'warn',
        User::STATUS_REJECTED, BorrowingVerification::STATUS_REJECTED, EquipmentAvailability::UNDER_MAINTENANCE => 'bad',
        default => null,
    };
@endphp

<span {{ $attributes->class(['badge', 'badge-'.$tone => $tone]) }}>{{ $slot->isEmpty() ? $status : $slot }}</span>
