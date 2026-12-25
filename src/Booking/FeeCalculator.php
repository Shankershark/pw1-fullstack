<?php
/*
Full Name: SHANKER A/L LECHUMANAN
Student Reg. Number: 18DIT24F1132
Class: DIT4A
Track & Group: Software and Application Development
Course: DFP40443 - Full Stack Web Development
Assessment: Practical Work 1
Academic Session: Session II: 2026/2027
*/

declare(strict_types=1);

namespace App\Booking;

use DateTimeImmutable;
use InvalidArgumentException;

class FeeCalculator
{
    /** @param array<string, array{id?: string, name?: string, type?: string, normalRate: float|int, peakRate: float|int}> $courts */
    public function __construct(private array $courts)
    {
    }

    public function calculateBookingFee(string $courtId, string $startTime, int $hours): float
    {
        if (!isset($this->courts[$courtId])) {
            throw new InvalidArgumentException("Invalid court ID: {$courtId}");
        }

        if ($hours < 1 || $hours > 4) {
            throw new InvalidArgumentException('Booking duration must be between 1 and 4 hours.');
        }

        $start = DateTimeImmutable::createFromFormat('!H:i', $startTime);
        if ($start === false || $start->format('H:i') !== $startTime) {
            throw new InvalidArgumentException("Invalid start time format: {$startTime}");
        }

        $startHour = (int) $start->format('H');
        $endHour = $startHour + $hours;

        if ($startHour < 8 || $endHour > 22) {
            throw new InvalidArgumentException('Bookings must be between 08:00 and 22:00.');
        }

        $court = $this->courts[$courtId];
        $normalRate = (float) $court['normalRate'];
        $peakRate = (float) $court['peakRate'];

        $subtotal = 0.0;
        for ($hour = $startHour; $hour < $endHour; $hour++) {
            $isPeak = ($hour >= 17 && $hour < 22);
            $subtotal += $isPeak ? $peakRate : $normalRate;
        }

        if ($hours >= 3) {
            $subtotal *= 0.90;
        }

        return round($subtotal, 2);
    }
}