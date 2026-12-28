<?php

namespace App\Support\Veille;

use Illuminate\Support\Str;

/** Pays d'Afrique subsaharienne : noms, codes et repérage dans un texte français ou anglais. */
class Countries
{
    /** Avis couvrant plusieurs pays de la région. */
    public const REGION = 'REG';

    /** code => [nom, code à 3 lettres, autres noms (sans accent, en minuscules)] */
    public const ALL = [
        'ZA' => ['Afrique du Sud', 'ZAF', ['south africa']],
        'AO' => ['Angola', 'AGO', []],
        'BJ' => ['Bénin', 'BEN', ['cotonou']],
        'BW' => ['Botswana', 'BWA', []],
        'BF' => ['Burkina Faso', 'BFA', ['burkina', 'ouagadougou']],
        'BI' => ['Burundi', 'BDI', ['bujumbura']],
        'CV' => ['Cabo Verde', 'CPV', ['cape verde', 'cap vert']],
        'CM' => ['Cameroun', 'CMR', ['cameroon', 'yaounde', 'douala']],
        'KM' => ['Comores', 'COM', ['comoros', 'union des comores']],
        'CG' => ['Congo', 'COG', ['congo republic of', 'republic of congo', 'republic of the congo', 'republique du congo', 'congo brazzaville', 'brazzaville', 'pointe noire']],
        'CD' => ['RD Congo', 'COD', ['congo democratic republic of', 'congo dem republic', 'congo dem rep', 'democratic republic of the congo', 'democratic republic of congo', 'republique democratique du congo', 'dr congo', 'drc', 'rdc', 'congo kinshasa', 'kinshasa', 'lubumbashi', 'goma']],
        'CI' => ["Côte d'Ivoire", 'CIV', ['ivory coast', 'abidjan', 'yamoussoukro']],
        'DJ' => ['Djibouti', 'DJI', []],
        'ER' => ['Érythrée', 'ERI', ['eritrea']],
        'SZ' => ['Eswatini', 'SWZ', ['swaziland']],
        'ET' => ['Éthiopie', 'ETH', ['ethiopia', 'addis ababa']],
        'GA' => ['Gabon', 'GAB', ['libreville']],
        'GM' => ['Gambie', 'GMB', ['gambia', 'gambia the', 'the gambia', 'banjul']],
        'GH' => ['Ghana', 'GHA', ['accra']],
        'GN' => ['Guinée', 'GIN', ['guinea', 'republique de guinee', 'conakry']],
        'GW' => ['Guinée-Bissau', 'GNB', ['guinea bissau', 'bissau']],
        'GQ' => ['Guinée équatoriale', 'GNQ', ['equatorial guinea', 'malabo']],
        'KE' => ['Kenya', 'KEN', ['nairobi']],
        'LS' => ['Lesotho', 'LSO', ['maseru']],
        'LR' => ['Libéria', 'LBR', ['monrovia']],
        'MG' => ['Madagascar', 'MDG', ['antananarivo']],
        'MW' => ['Malawi', 'MWI', ['lilongwe']],
        'ML' => ['Mali', 'MLI', ['bamako']],
        'MU' => ['Maurice', 'MUS', ['mauritius', 'ile maurice']],
        'MR' => ['Mauritanie', 'MRT', ['mauritania', 'nouakchott']],
        'MZ' => ['Mozambique', 'MOZ', ['maputo']],
        'NA' => ['Namibie', 'NAM', ['namibia', 'windhoek']],
        'NE' => ['Niger', 'NER', ['niamey']],
        'NG' => ['Nigéria', 'NGA', ['abuja', 'lagos']],
        'UG' => ['Ouganda', 'UGA', ['uganda', 'kampala']],
        'CF' => ['République centrafricaine', 'CAF', ['central african republic', 'centrafrique', 'rca', 'bangui']],
        'RW' => ['Rwanda', 'RWA', ['kigali']],
        'ST' => ['Sao Tomé-et-Principe', 'STP', ['sao tome and principe', 'sao tome']],
        'SN' => ['Sénégal', 'SEN', ['dakar']],
        'SC' => ['Seychelles', 'SYC', []],
        'SL' => ['Sierra Leone', 'SLE', ['freetown']],
        'SO' => ['Somalie', 'SOM', ['somalia', 'mogadishu']],
        'SD' => ['Soudan', 'SDN', ['sudan', 'khartoum']],
        'SS' => ['Soudan du Sud', 'SSD', ['south sudan', 'juba']],
        'TZ' => ['Tanzanie', 'TZA', ['tanzania', 'tanzania united republic of', 'dar es salaam', 'dodoma']],
        'TD' => ['Tchad', 'TCD', ['chad', 'n djamena', 'ndjamena']],
        'TG' => ['Togo', 'TGO', ['lome']],
        'ZM' => ['Zambie', 'ZMB', ['zambia', 'lusaka']],
        'ZW' => ['Zimbabwe', 'ZWE', ['harare']],
    ];

    private const REGIONS = ['western and central africa', 'eastern and southern africa', 'western africa', 'central africa', 'eastern africa', 'southern africa', 'west africa', 'east africa', 'sub saharan africa',
        'afrique de l ouest', 'afrique centrale', 'afrique de l est', 'afrique australe', 'afrique subsaharienne', 'afrique francophone', 'africa', 'afrique', 'sahel', 'uemoa', 'cedeao', 'ecowas', 'cemac'];

    private static ?array $aliases = null;

    public static function name(?string $code): string
    {
        return $code === self::REGION ? 'Plusieurs pays' : (self::ALL[$code][0] ?? 'Pays à vérifier');
    }

    /** Texte réduit à des mots sans accent, pour les comparaisons. */
    public static function plain(?string $text): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower(Str::ascii((string) $text))));
    }

    /** Pays cité dans un texte : le nom le plus long l'emporte (Guinée-Bissau avant Guinée). */
    public static function detect(?string $text): ?string
    {
        $t = ' ' . str_replace('papua new guinea', '', self::plain($text)) . ' ';
        foreach (self::aliases() as $alias => $code) {
            if (str_contains($t, " {$alias} ")) {
                return $code;
            }
        }
        foreach (self::REGIONS as $r) {
            if (str_contains($t, " {$r} ")) {
                return self::REGION;
            }
        }
        return null;
    }

    /** Code à 3 lettres (ISO) → code à 2 lettres. */
    public static function fromIso3(?string $iso3): ?string
    {
        static $map = null;
        $map ??= array_flip(array_map(fn ($c) => $c[1], self::ALL));
        return $map[strtoupper((string) $iso3)] ?? null;
    }

    private static function aliases(): array
    {
        if (self::$aliases === null) {
            $a = [];
            foreach (self::ALL as $code => [$name, , $others]) {
                foreach ([self::plain($name), ...$others] as $x) {
                    $a[$x] = $code;
                }
            }
            uksort($a, fn ($x, $y) => strlen($y) <=> strlen($x));
            self::$aliases = $a;
        }
        return self::$aliases;
    }
}
