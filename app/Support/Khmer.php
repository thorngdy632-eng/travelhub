<?php
namespace App\Support;

use Carbon\CarbonInterface;

class Khmer
{
    public static function number(int|float|string $value): string
    {
        return strtr((string) $value, ['0' => '០', '1' => '១', '2' => '២', '3' => '៣', '4' => '៤', '5' => '៥', '6' => '៦', '7' => '៧', '8' => '៨', '9' => '៩']);
    }

    public static function riel(int|float $value): string
    {
        return self::number(number_format($value)).' ៛';
    }

    public static function date(CarbonInterface $date): string
    {
        $months = ['មករា', 'កុម្ភៈ', 'មីនា', 'មេសា', 'ឧសភា', 'មិថុនា', 'កក្កដា', 'សីហា', 'កញ្ញា', 'តុលា', 'វិច្ឆិកា', 'ធ្នូ'];

        return 'ថ្ងៃទី'.self::number($date->day).' ខែ'.$months[$date->month - 1].' ឆ្នាំ'.self::number($date->year);
    }
}
