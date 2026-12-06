<?php

namespace App\Services;

use App\Models\Investment;
use App\Models\Investor;
use App\Models\RealEstateProject;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Server-side source of truth for an investment price. The browser calculator
 * is only a preview: every order is re-priced here from the stored project data.
 */
class InvestmentOrderService
{
    public function quote(RealEstateProject $project, ?int $unitId, string $mode, string $rawValue): array
    {
        if (! $project->isInvestmentOpen()) {
            $this->fail($this->t('پذیرش سرمایه‌گذاری برای این پروژه فعال نیست.', 'Investment is not open for this project.', 'الاستثمار غير مفعّل لهذا المشروع.'));
        }

        $unit = null;
        if ($unitId) {
            $unit = $project->units()->where('is_listed', true)->where('status', 'available')->find($unitId);
            if (! $unit) {
                $this->fail($this->t('واحد انتخاب‌شده در دسترس نیست.', 'The selected unit is not available.', 'الوحدة المختارة غير متاحة.'));
            }
        }

        $ppm = $project->pricePerMeterForFloor($unit?->floor);
        if (! $ppm) {
            $this->fail($this->t('قیمت برای این انتخاب ثبت نشده است.', 'No price is set for this selection.', 'لا يوجد سعر لهذا الاختيار.'));
        }

        $value = $this->latin($rawValue);

        if ($mode === 'area') {
            $area = round((float) preg_replace('/[^0-9.]/', '', $value), 2);
            $amount = (int) round($area * $ppm);
        } else {
            $amount = (int) preg_replace('/\D/', '', $value);
            $area = round($amount / $ppm, 2);
        }

        if ($area < 0.01 || $amount <= 0) {
            $this->fail($this->t('متراژ یا مبلغ واردشده معتبر نیست.', 'The area or amount entered is not valid.', 'المساحة أو المبلغ المدخل غير صالح.'));
        }

        $min = (int) $project->min_investment_amount;
        if ($min && $amount < $min) {
            $this->fail($this->t(
                'حداقل مبلغ سرمایه‌گذاری ' . number_format($min) . ' تومان است.',
                'The minimum investment is ' . number_format($min) . ' Toman.',
                'الحد الأدنى للاستثمار ' . number_format($min) . ' تومان.'
            ));
        }

        $limit = $unit ? (float) $unit->area : (float) $project->investable_area; // 0 = no limit set
        if ($limit > 0) {
            $sold = (float) Investment::query()
                ->where('real_estate_project_id', $project->id)
                ->when($unit, fn ($q) => $q->where('property_unit_id', $unit->id))
                ->where('status', Investment::STATUS_PAID)
                ->sum('area');

            if ($area > $limit - $sold + 0.0001) {
                $this->fail($this->t('متراژ واردشده بیشتر از متراژ قابل‌عرضه است.', 'The area exceeds the available area.', 'المساحة المدخلة أكبر من المساحة المتاحة.'));
            }
        }

        return [
            'unit' => $unit,
            'floor' => $unit?->floor,
            'area' => $area,
            'price_per_meter' => $ppm,
            'amount' => $amount,
            'mode' => $mode,
        ];
    }

    /** Creates an order that waits for payment. No money moves here. */
    public function createPending(Investor $investor, RealEstateProject $project, array $quote): Investment
    {
        return Investment::create([
            'code' => $this->uniqueCode(),
            'investor_id' => $investor->id,
            'real_estate_project_id' => $project->id,
            'property_unit_id' => $quote['unit']?->id,
            'floor' => $quote['floor'],
            'area' => $quote['area'],
            'price_per_meter' => $quote['price_per_meter'],
            'amount' => $quote['amount'],
            'input_mode' => $quote['mode'],
            'status' => Investment::STATUS_PENDING_PAYMENT,
        ]);
    }

    private function uniqueCode(): string
    {
        do {
            $code = 'PM-' . strtoupper(Str::random(8));
        } while (Investment::where('code', $code)->exists());

        return $code;
    }

    private function latin(string $value): string
    {
        return strtr($value, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '٫' => '.', '٬' => '', ',' => '',
        ]);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['value' => $message]);
    }

    private function t(string $fa, string $en, string $ar): string
    {
        return match (app()->getLocale()) {
            'fa' => $fa,
            'ar' => $ar,
            default => $en,
        };
    }
}
