<?php

namespace App\Services;

use Illuminate\Support\Str;

class FiscalProductClassifierService
{
    /**
     * @param  array{name?:string,description?:string,category?:string}  $product
     * @param  array{regime_tributario?:int|string,fiscal_uf?:string,destino_uf?:string|null}  $context
     * @return array{fiscal_ncm:string,fiscal_cfop:string,fiscal_unidade:string,fiscal_icms_origem:string,fiscal_icms_cst:string,fiscal_class:string,fiscal_confidence:float,fiscal_source:string,fiscal_keywords:array<int,string>}
     */
    public function classify(array $product, array $context = []): array
    {
        $classes = (array) config('fiscal.classes', []);
        $defaults = (array) config('fiscal.defaults', []);

        $name = (string) ($product['name'] ?? '');
        $description = (string) ($product['description'] ?? '');
        $category = (string) ($product['category'] ?? '');

        $normalizedText = $this->normalizeText(trim($name.' '.$description.' '.$category));
        $tokens = collect(preg_split('/\s+/', $normalizedText) ?: [])->filter()->values()->all();

        $bestClass = 'default_food';
        $bestScore = 0.0;
        $bestKeywords = [];

        foreach ($classes as $classKey => $rule) {
            $keywords = collect((array) ($rule['keywords'] ?? []))
                ->map(fn ($k) => $this->normalizeText((string) $k))
                ->filter()
                ->unique()
                ->values()
                ->all();

            if (empty($keywords)) {
                continue;
            }

            $score = 0.0;
            $matched = [];

            foreach ($keywords as $keyword) {
                if (str_contains($normalizedText, $keyword)) {
                    $score += 3.0;
                    $matched[] = $keyword;
                    continue;
                }

                foreach ($tokens as $token) {
                    if (strlen($token) < 4 || strlen($keyword) < 4) {
                        continue;
                    }

                    if (levenshtein($token, $keyword) <= 1) {
                        $score += 1.2;
                        $matched[] = $keyword;
                        break;
                    }
                }
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestClass = (string) $classKey;
                $bestKeywords = array_values(array_unique($matched));
            }
        }

        $rule = (array) ($classes[$bestClass] ?? $classes['default_food'] ?? []);
        $confidence = $bestScore <= 0 ? 0.4 : min(0.99, 0.45 + ($bestScore * 0.06));

        return [
            'fiscal_ncm' => $this->digits((string) ($rule['ncm'] ?? ($defaults['ncm'] ?? '21069090')), 8, '21069090'),
            'fiscal_cfop' => $this->resolveCfop($context),
            'fiscal_unidade' => $this->normalizeUnit((string) ($rule['unidade'] ?? ($defaults['unidade'] ?? 'UN'))),
            'fiscal_icms_origem' => '0',
            'fiscal_icms_cst' => $this->resolveIcmsCst($context),
            'fiscal_class' => $bestClass,
            'fiscal_confidence' => round($confidence, 2),
            'fiscal_source' => 'auto_keywords_v1',
            'fiscal_keywords' => $bestKeywords,
        ];
    }

    /**
     * @param  array{regime_tributario?:int|string,fiscal_uf?:string,destino_uf?:string|null}  $context
     */
    private function resolveCfop(array $context): string
    {
        $stateRules = (array) config('fiscal.state_rules', []);
        $defaults = (array) config('fiscal.defaults', []);

        $emitenteUf = Str::upper(trim((string) ($context['fiscal_uf'] ?? '')));
        $destinoUf = Str::upper(trim((string) ($context['destino_uf'] ?? '')));

        $rule = (array) ($stateRules[$emitenteUf] ?? []);
        if ($destinoUf !== '' && $emitenteUf !== '' && $destinoUf !== $emitenteUf) {
            return $this->digits((string) ($rule['cfop_interestadual'] ?? '6102'), 4, '6102');
        }

        return $this->digits((string) ($rule['cfop_interno'] ?? ($defaults['cfop'] ?? '5102')), 4, '5102');
    }

    /**
     * @param  array{regime_tributario?:int|string,fiscal_uf?:string,destino_uf?:string|null}  $context
     */
    private function resolveIcmsCst(array $context): string
    {
        $map = (array) config('fiscal.regime_icms', []);
        $defaults = (array) config('fiscal.defaults', []);
        $regime = (string) ($context['regime_tributario'] ?? '1');

        return $this->digits((string) ($map[$regime] ?? ($defaults['icms_cst'] ?? '102')), 3, '102');
    }

    private function normalizeUnit(string $value): string
    {
        $unit = Str::upper(trim($value));

        return $unit === '' ? 'UN' : mb_substr($unit, 0, 6);
    }

    private function digits(string $value, int $length, string $fallback): string
    {
        $digits = preg_replace('/\D+/', '', $value) ?: '';
        if (strlen($digits) !== $length) {
            return $fallback;
        }

        return $digits;
    }

    private function normalizeText(string $value): string
    {
        $text = Str::of($value)
            ->lower()
            ->ascii()
            ->replaceMatches('/[^a-z0-9\s]/', ' ')
            ->replaceMatches('/\s+/', ' ')
            ->trim();

        return (string) $text;
    }
}
