<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Carbon\Carbon;

class OfficerScanResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // Inherit everything from standard VisitResource
        $data = (new VisitResource($this->resource))->toArray($request);

        $today = Carbon::today('Asia/Jakarta')->format('Y-m-d');
        $visitDate = $this->visit_date ? Carbon::parse($this->visit_date)->format('Y-m-d') : null;
        $isInvalidDate = ($this->status === 'pending' && $visitDate && $visitDate !== $today);
        
        // Inject PII fields only for Officer Scan Context
        if ($this->relationLoaded('visitor') && $this->visitor) {
            if ($isInvalidDate) {
                $data['visitor']['name'] = $this->maskName($this->visitor->full_name);
                $data['visitor']['nik'] = $this->maskNik($this->visitor->nik);
                $data['visitor']['phone'] = $this->maskPhone($this->visitor->phone);
                $data['visitor']['email'] = $this->maskEmail($this->visitor->email);
            } else {
                $data['visitor']['nik'] = $this->visitor->nik;
                $data['visitor']['phone'] = $this->visitor->phone;
                $data['visitor']['email'] = $this->visitor->email;
            }
        }

        // Inject members array
        if ($this->relationLoaded('members') && $this->members) {
            $data['members'] = $this->members->map(function ($member) use ($isInvalidDate) {
                return [
                    'name' => $isInvalidDate ? $this->maskName($member->name) : $member->name
                ];
            })->toArray();
        }

        return $data;
    }

    private function maskName(?string $name): ?string
    {
        if (!$name || $name === '-' || $name === 'Tidak tersedia') {
            return $name ?? '-';
        }
        $parts = explode(' ', $name);
        $maskedParts = array_map(function ($part) {
            if (!$part) return '';
            $len = mb_strlen($part);
            if ($len <= 2) {
                return mb_substr($part, 0, 1) . '*';
            }
            if ($len === 3) {
                return mb_substr($part, 0, 1) . '*' . mb_substr($part, 2, 1);
            }
            return mb_substr($part, 0, 1) . str_repeat('*', max(1, $len - 2)) . mb_substr($part, -1, 1);
        }, $parts);
        return implode(' ', $maskedParts);
    }

    private function maskNik(?string $nik): ?string
    {
        if (!$nik || $nik === '-') return '-';
        $clean = trim($nik);
        $len = strlen($clean);
        if ($len <= 8) {
            return substr($clean, 0, 2) . str_repeat('*', max(2, $len - 2));
        }
        return substr($clean, 0, 4) . '********' . substr($clean, -4);
    }

    private function maskPhone(?string $phone): ?string
    {
        if (!$phone || $phone === '-') return '-';
        $clean = trim($phone);
        $len = strlen($clean);
        if ($len <= 6) {
            return substr($clean, 0, 2) . str_repeat('*', max(2, $len - 2));
        }
        return substr($clean, 0, 4) . '****' . substr($clean, -4);
    }

    private function maskEmail(?string $email): ?string
    {
        if (!$email || $email === '-') return '-';
        $clean = trim($email);
        $atPos = strpos($clean, '@');
        if ($atPos === false || $atPos <= 0) {
            return $this->maskName($clean);
        }
        $user = substr($clean, 0, $atPos);
        $domain = substr($clean, $atPos);
        if (strlen($user) <= 2) {
            return substr($user, 0, 1) . '***' . $domain;
        }
        return substr($user, 0, 2) . '***' . $domain;
    }
}
