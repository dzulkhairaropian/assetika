<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Http\Request;

enum HandoverLanguage: string
{
    case English = 'en';
    case Indonesian = 'id';

    public static function fromRequest(Request $request): self
    {
        $value = $request->query('lang', self::English->value);

        return (is_string($value) ? self::tryFrom($value) : null) ?? abort(422, 'Unsupported document language.');
    }

    public function label(): string
    {
        return match ($this) {
            self::English => 'English',
            self::Indonesian => 'Bahasa Indonesia',
        };
    }

    public function text(string $key, array $values = []): string
    {
        return __('handover.'.$key, $values, $this->value);
    }

    public function date(CarbonInterface $date, string $format = 'd M Y'): string
    {
        return $date->copy()->locale($this->value)->translatedFormat($format);
    }

    public function condition(?string $value): ?string
    {
        return match ($value) {
            'Good', 'Fair', 'Damaged', 'Returned' => $this->text(strtolower($value)),
            default => $value,
        };
    }

    public function filename(string $filename): string
    {
        return $this === self::English ? $filename : substr($filename, 0, -4).'-ID.pdf';
    }
}
