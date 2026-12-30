<?php

namespace App\Services;

use App\Models\OpeningHour;
use App\Models\Setting;
use Carbon\CarbonImmutable;

class BusinessHours
{
    public function now(): CarbonImmutable
    {
        return now()->setTimezone(config('app.business_timezone', 'Asia/Kolkata'))->toImmutable();
    }

    /** @return array{state:string,next:?string,label:string}  state: open|busy|closed */
    public function state(): array
    {
        if (Setting::get('ops.force_closed', false)) {
            return ['state' => 'closed', 'next' => null, 'label' => 'Closed today'];
        }
        $n = $this->now();
        $today = OpeningHour::where('weekday', $n->dayOfWeek)->first();
        if (! $today || $today->is_closed || ! $today->open_time) {
            return ['state' => 'closed', 'next' => $this->nextOpenLabel($n), 'label' => 'Closed'];
        }
        $open = CarbonImmutable::parse($today->open_time)->setDate($n->year, $n->month, $n->day);
        $close = CarbonImmutable::parse($today->close_time)->setDate($n->year, $n->month, $n->day);
        if ($close->lte($open)) {
            $close = $close->addDay();
        }
        if ($n->between($open, $close)) {
            return Setting::get('ops.busy_mode', false)
                ? ['state' => 'busy', 'next' => null, 'label' => 'Busy — orders may take longer']
                : ['state' => 'open', 'next' => null, 'label' => 'Open now'];
        }

        return ['state' => 'closed', 'next' => $open->format('g:i A'), 'label' => 'Closed — opens '.$open->format('g:i A')];
    }

    private function nextOpenLabel(CarbonImmutable $n): ?string
    {
        for ($i = 0; $i < 8; $i++) {
            $d = $n->addDays($i);
            $h = OpeningHour::where('weekday', $d->dayOfWeek)->first();
            if ($h && ! $h->is_closed && $h->open_time) {
                $open = CarbonImmutable::parse($h->open_time)->setDate($d->year, $d->month, $d->day);
                if ($open->gt($n)) {
                    return ($i === 0 ? '' : $d->format('D ')).$open->format('g:i A');
                }
            }
        }

        return null;
    }
}
