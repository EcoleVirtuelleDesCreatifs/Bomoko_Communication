<?php

namespace App\Support\I18n;

use App\Models\Translation;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Traduction automatique des nouveaux textes (facultatif) : renseigner DEEPL_API_KEY dans .env. */
class DeepL
{
    public static function enabled(): bool
    {
        return filled(config('services.deepl.key'));
    }

    /** Traduit au plus $max textes en attente ; renvoie le nombre de textes traduits. */
    public static function pending(int $max = 50): int
    {
        if (!self::enabled()) {
            return 0;
        }
        $done = 0;
        // 25 textes par envoi : les longs paragraphes restent sous la limite de taille d'une requête
        foreach (Translation::where('status', 'missing')->orderBy('id')->take($max)->get()->chunk(25) as $rows) {
            $rows = $rows->values();
            try {
                $res = Http::withHeaders(['Authorization' => 'DeepL-Auth-Key ' . config('services.deepl.key')])->timeout(20)->post(self::endpoint(), [
                    'text' => $rows->map(fn ($r) => self::toXml($r->source))->all(),
                    'source_lang' => 'FR', 'target_lang' => 'EN-GB', 'tag_handling' => 'xml',
                ])->throw()->json('translations');
            } catch (\Throwable $e) {
                Log::warning('Traduction DeepL impossible : ' . $e->getMessage());
                break;
            }
            foreach ($rows as $i => $row) {
                $target = self::fromXml((string) ($res[$i]['text'] ?? ''));
                if ($target !== '' && Translator::sameMarks($row->source, $target)) {
                    $row->update(['target' => $target, 'status' => 'auto']);
                    $done++;
                } else {
                    $row->update(['status' => 'review']);      // repères perdus : à traduire à la main
                }
            }
        }
        return $done;
    }

    private static function endpoint(): string
    {
        return 'https://' . (str_ends_with((string) config('services.deepl.key'), ':fx') ? 'api-free' : 'api') . '.deepl.com/v2/translate';
    }

    private static function toXml(string $s): string
    {
        $parts = preg_split('~(</?x\d+/?>|\{d?\d+\})~', $s, -1, PREG_SPLIT_DELIM_CAPTURE);
        return implode('', array_map(fn ($p) => match (true) {
            (bool) preg_match('~^</?x\d+/?>$~', $p) => $p,
            (bool) preg_match('~^\{(d?)(\d+)\}$~', $p, $m) => $m[1] ? "<d{$m[2]}/>" : "<n{$m[2]}/>",
            default => htmlspecialchars($p, ENT_XML1 | ENT_NOQUOTES, 'UTF-8'),
        }, $parts));
    }

    private static function fromXml(string $s): string
    {
        $s = preg_replace(['~<n(\d+)\s*/>|<n(\d+)></n\d+>~', '~<d(\d+)\s*/>|<d(\d+)></d\d+>~', '~<(x\d+)></\1>|<(x\d+)\s+/>~'], ['{$1$2}', '{d$1$2}', '<$1$2/>'], $s);
        return html_entity_decode($s, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
}
