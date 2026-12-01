<?php
declare(strict_types=1);

namespace App;

/**
 * Analisi dello user agent: browser e versione, sistema operativo e versione,
 * tipo di dispositivo, marca e modello, browser integrati nelle app (Instagram,
 * Facebook, TikTok...) e riconoscimento di bot e crawler (motori di ricerca,
 * crawler delle IA, strumenti SEO, anteprime dei social, monitoraggio).
 */
final class UserAgent
{
    /** @var array<int,array{0:string,1:string,2:string}> [regex, nome, categoria] */
    private const BOTS = [
        ['/googlebot|google-inspectiontool|googleother|adsbot-google|mediapartners-google|storebot-google/i', 'Googlebot', 'search'],
        ['/bingbot|bingpreview|msnbot|adidxbot/i', 'Bingbot', 'search'],
        ['/yandex(bot|images|metrika)?/i', 'YandexBot', 'search'],
        ['/baiduspider/i', 'Baiduspider', 'search'],
        ['/duckduckbot|duckassistbot/i', 'DuckDuckBot', 'search'],
        ['/applebot/i', 'Applebot', 'search'],
        ['/slurp/i', 'Yahoo Slurp', 'search'],
        ['/seznambot/i', 'SeznamBot', 'search'],
        ['/petalbot/i', 'PetalBot', 'search'],
        ['/qwantbot|qwantify/i', 'Qwant', 'search'],
        ['/sogou/i', 'Sogou', 'search'],
        ['/gptbot/i', 'GPTBot (OpenAI)', 'ai'],
        ['/chatgpt-user/i', 'ChatGPT-User', 'ai'],
        ['/oai-searchbot/i', 'OAI-SearchBot', 'ai'],
        ['/claudebot|claude-web|claude-user|claude-searchbot|anthropic-ai/i', 'ClaudeBot (Anthropic)', 'ai'],
        ['/perplexitybot|perplexity-user/i', 'PerplexityBot', 'ai'],
        ['/ccbot/i', 'CCBot (Common Crawl)', 'ai'],
        ['/bytespider/i', 'Bytespider (ByteDance)', 'ai'],
        ['/amazonbot/i', 'Amazonbot', 'ai'],
        ['/meta-externalagent|meta-externalfetcher|facebookbot/i', 'Meta AI crawler', 'ai'],
        ['/cohere-ai|cohere-training/i', 'Cohere', 'ai'],
        ['/mistralai-user/i', 'MistralAI', 'ai'],
        ['/youbot/i', 'YouBot', 'ai'],
        ['/diffbot/i', 'Diffbot', 'ai'],
        ['/timpibot|imagesiftbot|omgili/i', 'Other AI crawlers', 'ai'],
        ['/ahrefsbot|ahrefssiteaudit/i', 'AhrefsBot', 'seo'],
        ['/semrushbot|siteauditbot/i', 'SemrushBot', 'seo'],
        ['/mj12bot/i', 'MJ12bot (Majestic)', 'seo'],
        ['/dotbot/i', 'DotBot (Moz)', 'seo'],
        ['/rogerbot/i', 'Rogerbot (Moz)', 'seo'],
        ['/dataforseobot/i', 'DataForSeoBot', 'seo'],
        ['/blexbot/i', 'BLEXBot', 'seo'],
        ['/screaming frog/i', 'Screaming Frog', 'seo'],
        ['/serpstatbot/i', 'SerpstatBot', 'seo'],
        ['/seekport/i', 'SeekportBot', 'seo'],
        ['/barkrowler/i', 'Barkrowler', 'seo'],
        ['/facebookexternalhit|facebookcatalog/i', 'Facebook (link preview)', 'social'],
        ['/twitterbot/i', 'X / Twitter (link preview)', 'social'],
        ['/linkedinbot/i', 'LinkedIn (link preview)', 'social'],
        ['/slackbot|slack-imgproxy/i', 'Slack (link preview)', 'social'],
        ['/discordbot/i', 'Discord (link preview)', 'social'],
        ['/whatsapp/i', 'WhatsApp (link preview)', 'social'],
        ['/telegrambot/i', 'Telegram (link preview)', 'social'],
        ['/pinterestbot|pinterest\/0/i', 'Pinterest', 'social'],
        ['/redditbot/i', 'Reddit (link preview)', 'social'],
        ['/skypeuripreview|teams/i', 'Skype / Teams (link preview)', 'social'],
        ['/uptimerobot/i', 'UptimeRobot', 'monitor'],
        ['/pingdom/i', 'Pingdom', 'monitor'],
        ['/statuscake/i', 'StatusCake', 'monitor'],
        ['/site24x7/i', 'Site24x7', 'monitor'],
        ['/betteruptime|better uptime/i', 'Better Uptime', 'monitor'],
        ['/chrome-lighthouse|lighthouse|pagespeed|gtmetrix/i', 'Lighthouse / PageSpeed', 'monitor'],
        ['/headlesschrome|phantomjs|puppeteer|playwright|selenium/i', 'Headless browser', 'tool'],
        ['/curl|wget|python-requests|python-urllib|aiohttp|httpx|go-http-client|java\/|okhttp|axios|node-fetch|undici|libwww|apache-httpclient|guzzlehttp|scrapy|postmanruntime|insomnia/i', 'HTTP script or library', 'tool'],
        ['/bot|crawl|spider|slurp|preview|fetcher|scanner|monitor|validator/i', 'Other bots', 'other'],
    ];

    /** @return array{name:string,category:string}|null */
    public static function bot(string $ua): ?array
    {
        if ($ua === '') {
            return ['name' => 'Empty user agent', 'category' => 'tool'];
        }
        foreach (self::BOTS as [$re, $name, $cat]) {
            if (preg_match($re, $ua)) {
                return ['name' => $name, 'category' => $cat];
            }
        }
        return null;
    }

    /** Categoria di un bot a partire dal nome registrato nelle statistiche */
    public static function categoryOf(string $name): string
    {
        foreach (self::BOTS as [, $botName, $cat]) {
            if ($botName === $name) {
                return $cat;
            }
        }
        return $name === 'Empty user agent' ? 'tool' : 'other';
    }

    /** @return array<string,string|null> */
    public static function parse(string $ua): array
    {
        [$browser, $bver] = self::browser($ua);
        [$os, $over] = self::os($ua);
        [$brand, $model] = self::device($ua, $os);
        return [
            'browser' => $browser,
            'browser_ver' => $bver,
            'os' => $os,
            'os_ver' => $over,
            'device' => Stats::device($ua),
            'device_brand' => $brand,
            'device_model' => $model,
            'in_app' => self::inApp($ua),
        ];
    }

    /** @return array{0:string,1:?string} */
    private static function browser(string $ua): array
    {
        $map = [
            ['/EdgA?\/(\d+)|EdgiOS\/(\d+)|Edge\/(\d+)/', 'Edge'],
            ['/OPR\/(\d+)|Opera\/.*Version\/(\d+)|OPiOS\/(\d+)/', 'Opera'],
            ['/SamsungBrowser\/(\d+)/', 'Samsung Internet'],
            ['/YaBrowser\/(\d+)/', 'Yandex'],
            ['/UCBrowser\/(\d+)/', 'UC Browser'],
            ['/Vivaldi\/(\d+)/', 'Vivaldi'],
            ['/DuckDuckGo\/(\d+)|Ddg\/(\d+)/', 'DuckDuckGo'],
            ['/Firefox\/(\d+)|FxiOS\/(\d+)/', 'Firefox'],
            ['/CriOS\/(\d+)/', 'Chrome'],
            ['/Chrome\/(\d+)/', 'Chrome'],
            ['/Version\/(\d+)[\d.]* (Mobile\/\S+ )?Safari/', 'Safari'],
            ['/MSIE (\d+)|Trident\/.*rv:(\d+)/', 'Internet Explorer'],
        ];
        foreach ($map as [$re, $name]) {
            if (preg_match($re, $ua, $m)) {
                $ver = null;
                for ($i = 1; $i < count($m); $i++) {
                    if ($m[$i] !== '' && ctype_digit($m[$i])) {
                        $ver = $m[$i];
                        break;
                    }
                }
                return [$name, $ver];
            }
        }
        // Su iPhone e iPad le app (Facebook, Instagram...) usano il motore di Safari
        if (preg_match('/(iPhone|iPad|iPod|Macintosh).*AppleWebKit/', $ua)) {
            return ['Safari', null];
        }
        return ['Other', null];
    }

    /** @return array{0:string,1:?string} */
    private static function os(string $ua): array
    {
        if (preg_match('/Windows NT (\d+\.\d+)/', $ua, $m)) {
            $v = ['10.0' => '10/11', '6.3' => '8.1', '6.2' => '8', '6.1' => '7', '6.0' => 'Vista', '5.1' => 'XP'][$m[1]] ?? $m[1];
            return ['Windows', $v];
        }
        if (preg_match('/(?:iPhone|iPad|iPod).*? OS (\d+)[_\d]*/', $ua, $m)) {
            return ['iOS', $m[1]];
        }
        if (preg_match('/Android (\d+)/', $ua, $m)) {
            return ['Android', $m[1]];
        }
        if (stripos($ua, 'Android') !== false) {
            return ['Android', null];
        }
        if (preg_match('/CrOS/', $ua)) {
            return ['ChromeOS', null];
        }
        if (preg_match('/Mac OS X (\d+)[_.](\d+)/', $ua, $m)) {
            // Safari e Chrome bloccano la versione a 10.15: la vera arriva dai client hints
            return ['macOS', $m[1] === '10' && (int) $m[2] >= 15 ? null : $m[1] . '.' . $m[2]];
        }
        if (stripos($ua, 'Macintosh') !== false) {
            return ['macOS', null];
        }
        if (preg_match('/Ubuntu/i', $ua)) {
            return ['Linux', 'Ubuntu'];
        }
        if (preg_match('/Fedora/i', $ua)) {
            return ['Linux', 'Fedora'];
        }
        if (stripos($ua, 'Linux') !== false || stripos($ua, 'X11') !== false) {
            return ['Linux', null];
        }
        return ['Other', null];
    }

    /** @return array{0:?string,1:?string} */
    private static function device(string $ua, string $os): array
    {
        if (stripos($ua, 'iPhone') !== false) {
            return ['Apple', 'iPhone'];
        }
        if (stripos($ua, 'iPad') !== false) {
            return ['Apple', 'iPad'];
        }
        if ($os === 'macOS') {
            return ['Apple', 'Mac'];
        }
        if ($os === 'Android' && preg_match('/Android [\d.]+;(?: [a-z]{2}[-_][a-z]{2};)? ([^;)]+?)(?: Build\/|\))/i', $ua, $m)) {
            $model = trim(preg_replace('/^SAMSUNG\s+/i', '', $m[1]));
            if ($model === 'K' || $model === '') {
                return [null, null]; // user agent ridotto di Chrome: il modello arriva dai client hints
            }
            return [self::brandFromModel($model), substr($model, 0, 40)];
        }
        return [null, null];
    }

    public static function brandFromModel(string $model): ?string
    {
        $map = [
            '/^(SM-|GT-|SCH-|SAMSUNG|Galaxy)/i' => 'Samsung',
            '/^Pixel/i' => 'Google',
            '/^(Redmi|Mi |MI |POCO|M2\d{3}|2\d{3}[A-Z0-9]{4,}|Xiaomi)/i' => 'Xiaomi',
            '/^(moto|Motorola|XT\d)/i' => 'Motorola',
            '/^(ONEPLUS|OnePlus|IN20|KB20|LE21|NE22|CPH25)/i' => 'OnePlus',
            '/^(CPH|OPPO|PB|PC|PE)/i' => 'Oppo',
            '/^(RMX|realme)/i' => 'Realme',
            '/^(V2\d{3}|vivo)/i' => 'Vivo',
            '/^(HUAWEI|ELE-|VOG-|ANA-|LYA-|MAR-|JNY-|NOH-)/i' => 'Huawei',
            '/^(HONOR|ANY-|RMO-|REA-)/i' => 'Honor',
            '/^(Nokia|TA-)/i' => 'Nokia',
            '/^(LM-|LG)/i' => 'LG',
            '/^(XQ-|SO-|Sony)/i' => 'Sony',
            '/^(Lenovo|TB-)/i' => 'Lenovo',
            '/^(ASUS|ZS|ASUS_)/i' => 'Asus',
            '/^(TECNO|Infinix|itel)/i' => 'Transsion',
            '/^(KFT|KFM|KFON|KFQU|KFRA|KFS)/i' => 'Amazon',
        ];
        foreach ($map as $re => $brand) {
            if (preg_match($re, $model)) {
                return $brand;
            }
        }
        return null;
    }

    private static function inApp(string $ua): ?string
    {
        $map = [
            '/Instagram/i' => 'Instagram',
            '/FBAN|FBAV|FB_IAB|FBIOS/i' => 'Facebook',
            '/musical_ly|TikTok|BytedanceWebview|trill_/i' => 'TikTok',
            '/LinkedInApp/i' => 'LinkedIn',
            '/Snapchat/i' => 'Snapchat',
            '/Pinterest/i' => 'Pinterest',
            '/Twitter for|TwitterAndroid/i' => 'X / Twitter',
            '/MicroMessenger/i' => 'WeChat',
            '/\bLine\//i' => 'LINE',
            '/GSA\//' => 'Google App',
            '/Telegram/i' => 'Telegram',
            '/Teams\//i' => 'Microsoft Teams',
            '/; wv\)/' => 'WebView Android',
        ];
        foreach ($map as $re => $name) {
            if (preg_match($re, $ua)) {
                return $name;
            }
        }
        return null;
    }
}
