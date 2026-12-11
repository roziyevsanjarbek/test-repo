<?php

namespace Database\Seeders;

use App\Models\Currency;
use Illuminate\Database\Seeder;

class CurrencySeeder extends Seeder
{
    public function run(): void
    {
        $currencies = [
            [
                'code' => 'UZS',
                'name' => "So'm",
                'name_ru' => 'Сум',
                'name_en' => 'Uzbek Som',
                'symbol' => "so'm",
                'sort_order' => 1,
            ],
            [
                'code' => 'USD',
                'name' => 'Dollar',
                'name_ru' => 'Доллар США',
                'name_en' => 'US Dollar',
                'symbol' => '$',
                'sort_order' => 2,
            ],
            [
                'code' => 'EUR',
                'name' => 'Yevro',
                'name_ru' => 'Евро',
                'name_en' => 'Euro',
                'symbol' => '€',
                'sort_order' => 3,
            ],
            [
                'code' => 'RUB',
                'name' => 'Rubl',
                'name_ru' => 'Российский рубль',
                'name_en' => 'Russian Ruble',
                'symbol' => '₽',
                'sort_order' => 4,
            ],
            [
                'code' => 'KZT',
                'name' => 'Tenge',
                'name_ru' => 'Тенге',
                'name_en' => 'Kazakhstani Tenge',
                'symbol' => '₸',
                'sort_order' => 5,
            ],
            [
                'code' => 'KGS',
                'name' => "Som",
                'name_ru' => 'Сом',
                'name_en' => 'Kyrgyzstani Som',
                'symbol' => 'с',
                'sort_order' => 6,
            ],
            [
                'code' => 'TJS',
                'name' => 'Somoni',
                'name_ru' => 'Сомони',
                'name_en' => 'Tajikistani Somoni',
                'symbol' => 'ЅМ',
                'sort_order' => 7,
            ],
            [
                'code' => 'TMT',
                'name' => 'Manat',
                'name_ru' => 'Манат',
                'name_en' => 'Turkmenistan Manat',
                'symbol' => 'm',
                'sort_order' => 8,
            ],
            [
                'code' => 'CNY',
                'name' => 'Yuan',
                'name_ru' => 'Юань',
                'name_en' => 'Chinese Yuan',
                'symbol' => '¥',
                'sort_order' => 9,
            ],
            [
                'code' => 'KRW',
                'name' => 'Von',
                'name_ru' => 'Вона',
                'name_en' => 'South Korean Won',
                'symbol' => '₩',
                'sort_order' => 10,
            ],
            [
                'code' => 'SGD',
                'name' => 'Singapur dollari',
                'name_ru' => 'Сингапурский доллар',
                'name_en' => 'Singapore Dollar',
                'symbol' => 'S$',
                'sort_order' => 11,
            ],
            [
                'code' => 'BYN',
                'name' => 'Belarus rubli',
                'name_ru' => 'Белорусский рубль',
                'name_en' => 'Belarusian Ruble',
                'symbol' => 'Br',
                'sort_order' => 12,
            ],
            [
                'code' => 'TRY',
                'name' => 'Turk lirasi',
                'name_ru' => 'Турецкая лира',
                'name_en' => 'Turkish Lira',
                'symbol' => '₺',
                'sort_order' => 13,
            ],
            [
                'code' => 'AED',
                'name' => 'Dirham',
                'name_ru' => 'Дирхам ОАЭ',
                'name_en' => 'UAE Dirham',
                'symbol' => 'د.إ',
                'sort_order' => 14,
            ],
            [
                'code' => 'GBP',
                'name' => 'Funt sterling',
                'name_ru' => 'Фунт стерлингов',
                'name_en' => 'British Pound',
                'symbol' => '£',
                'sort_order' => 15,
            ],
            [
                'code' => 'JPY',
                'name' => 'Yapon iyenasi',
                'name_ru' => 'Японская иена',
                'name_en' => 'Japanese Yen',
                'symbol' => '¥',
                'sort_order' => 16,
            ],
            [
                'code' => 'PLN',
                'name' => 'Zlotiy',
                'name_ru' => 'Польский злотый',
                'name_en' => 'Polish Zloty',
                'symbol' => 'zł',
                'sort_order' => 17,
            ],
            [
                'code' => 'UAH',
                'name' => 'Grivna',
                'name_ru' => 'Гривна',
                'name_en' => 'Ukrainian Hryvnia',
                'symbol' => '₴',
                'sort_order' => 18,
            ],
            [
                'code' => 'CHF',
                'name' => 'Shveytsariya franki',
                'name_ru' => 'Швейцарский франк',
                'name_en' => 'Swiss Franc',
                'symbol' => 'CHF',
                'sort_order' => 19,
            ],
        ];

        foreach ($currencies as $currency) {
            Currency::updateOrCreate(
                ['code' => $currency['code']],
                $currency
            );
        }
    }
}
