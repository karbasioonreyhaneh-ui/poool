<?php
/**
 * Jalali Calendar Helper
 */

namespace Sans;

if (!defined('ABSPATH')) {
    exit;
}

class Jalali {
    
    /**
     * Convert Gregorian date to Jalali
     */
    public static function gregorian_to_jalali($gy, $gm, $gd) {
        $g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
        
        if ($gy > 1600) {
            $jy = 979;
            $gy -= 1600;
        } else {
            $jy = 0;
            $gy -= 621;
        }
        
        $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
        $days = (365 * $gy) + ((int)(($gy2 + 3) / 4)) - ((int)(($gy2 + 99) / 100)) + ((int)(($gy2 + 399) / 400)) - 80 + $gd + $g_d_m[$gm - 1];
        $jy += 33 * ((int)($days / 12053));
        $days %= 12053;
        $jy += 4 * ((int)($days / 1461));
        $days %= 1461;
        $jy += ((int)(($days - 1) / 365));
        
        if ($days > 365) {
            $days = ($days - 1) % 365;
        }
        
        if ($days < 186) {
            $jm = 1 + (int)($days / 31);
            $jd = 1 + ($days % 31);
        } else {
            $jm = 7 + (int)(($days - 186) / 30);
            $jd = 1 + (($days - 186) % 30);
        }
        
        return [$jy, $jm, $jd];
    }
    
    /**
     * Convert Jalali date to Gregorian
     */
    public static function jalali_to_gregorian($jy, $jm, $jd) {
        if ($jy > 979) {
            $gy = 1600;
            $jy -= 979;
        } else {
            $gy = 621;
        }
        
        $days = (365 * $jy) + ((int)($jy / 33)) * 8 + ((int)((($jy % 33) + 3) / 4)) + 78 + $jd + (($jm < 7) ? ($jm - 1) * 31 : (($jm - 7) * 30) + 186);
        $gy += 400 * ((int)($days / 146097));
        $days %= 146097;
        
        if ($days > 36524) {
            $gy += 100 * ((int)(--$days / 36524));
            $days %= 36524;
            if ($days >= 365) {
                $days++;
            }
        }
        
        $gy += 4 * ((int)($days / 1461));
        $days %= 1461;
        
        if ($days > 365) {
            $gy += (int)(($days - 1) / 365);
            $days = ($days - 1) % 365;
        }
        
        $gd = $days + 1;
        
        foreach ([0, 31, (($gy % 4 == 0 && $gy % 100 != 0) || ($gy % 400 == 0) ? 29 : 28), 31, 30, 31, 30, 31, 31, 30, 31, 30, 31] as $gm => $v) {
            if ($gd <= $v) {
                break;
            }
            $gd -= $v;
        }
        
        return [$gy, $gm, $gd];
    }
    
    /**
     * Get current Jalali date
     */
    public static function get_current_jalali() {
        return self::gregorian_to_jalali(date('Y'), date('m'), date('d'));
    }
    
    /**
     * Get Jalali month name
     */
    public static function get_month_name($month) {
        $months = [
            1 => __('فروردین', 'sans'),
            2 => __('اردیبهشت', 'sans'),
            3 => __('خرداد', 'sans'),
            4 => __('تیر', 'sans'),
            5 => __('مرداد', 'sans'),
            6 => __('شهریور', 'sans'),
            7 => __('مهر', 'sans'),
            8 => __('آبان', 'sans'),
            9 => __('آذر', 'sans'),
            10 => __('دی', 'sans'),
            11 => __('بهمن', 'sans'),
            12 => __('اسفند', 'sans')
        ];
        
        return isset($months[$month]) ? $months[$month] : $month;
    }
    
    /**
     * Get Jalali day name
     */
    public static function get_day_name($day) {
        $days = [
            1 => __('شنبه', 'sans'),
            2 => __('یکشنبه', 'sans'),
            3 => __('دوشنبه', 'sans'),
            4 => __('سه‌شنبه', 'sans'),
            5 => __('چهارشنبه', 'sans'),
            6 => __('پنج‌شنبه', 'sans'),
            7 => __('جمعه', 'sans')
        ];
        
        return isset($days[$day]) ? $days[$day] : $day;
    }
    
    /**
     * Get Jalali week days
     */
    public static function get_week_days() {
        return [
            __('شنبه', 'sans'),
            __('یکشنبه', 'sans'),
            __('دوشنبه', 'sans'),
            __('سه‌شنبه', 'sans'),
            __('چهارشنبه', 'sans'),
            __('پنج‌شنبه', 'sans'),
            __('جمعه', 'sans')
        ];
    }
    
    /**
     * Get days in Jalali month
     */
    public static function get_days_in_month($year, $month) {
        if ($month <= 6) {
            return 31;
        } elseif ($month <= 11) {
            return 30;
        } else {
            // Esfand (month 12)
            if (self::is_leap_year($year)) {
                return 30;
            } else {
                return 29;
            }
        }
    }
    
    /**
     * Check if Jalali year is leap year
     */
    public static function is_leap_year($year) {
        $mod = $year % 33;
        return in_array($mod, [1, 5, 9, 13, 17, 22, 26, 30]);
    }
    
    /**
     * Get first day of Jalali month (weekday)
     */
    public static function get_first_day_of_month($year, $month) {
        $gregorian = self::jalali_to_gregorian($year, $month, 1);
        $timestamp = mktime(0, 0, 0, $gregorian[1], $gregorian[2], $gregorian[0]);
        $weekday = date('w', $timestamp);
        
        // Convert to Jalali weekday (Saturday = 1, Friday = 7)
        return $weekday == 0 ? 7 : $weekday;
    }
    
    /**
     * Format Jalali date
     */
    public static function format_date($year, $month, $day, $format = 'Y/m/d') {
        $formatted = $format;
        $formatted = str_replace('Y', $year, $formatted);
        $formatted = str_replace('m', sprintf('%02d', $month), $formatted);
        $formatted = str_replace('d', sprintf('%02d', $day), $formatted);
        $formatted = str_replace('F', self::get_month_name($month), $formatted);
        
        return $formatted;
    }
    
    /**
     * Parse Jalali date string
     */
    public static function parse_date($date_string) {
        $parts = explode('/', $date_string);
        
        if (count($parts) === 3) {
            return [
                'year' => intval($parts[0]),
                'month' => intval($parts[1]),
                'day' => intval($parts[2])
            ];
        }
        
        return false;
    }
    
    /**
     * Get Jalali calendar grid for a month
     */
    public static function get_calendar_grid($year, $month) {
        $days_in_month = self::get_days_in_month($year, $month);
        $first_day = self::get_first_day_of_month($year, $month);
        
        $grid = [];
        $day = 1;
        
        // Add empty cells for days before the first day of month
        for ($i = 1; $i < $first_day; $i++) {
            $grid[] = null;
        }
        
        // Add days of the month
        for ($i = $day; $i <= $days_in_month; $i++) {
            $grid[] = $i;
        }
        
        return $grid;
    }
    
    /**
     * Convert Jalali date to timestamp
     */
    public static function jalali_to_timestamp($year, $month, $day) {
        $gregorian = self::jalali_to_gregorian($year, $month, $day);
        return mktime(0, 0, 0, $gregorian[1], $gregorian[2], $gregorian[0]);
    }
    
    /**
     * Convert timestamp to Jalali date
     */
    public static function timestamp_to_jalali($timestamp) {
        $year = date('Y', $timestamp);
        $month = date('m', $timestamp);
        $day = date('d', $timestamp);
        
        return self::gregorian_to_jalali($year, $month, $day);
    }
}