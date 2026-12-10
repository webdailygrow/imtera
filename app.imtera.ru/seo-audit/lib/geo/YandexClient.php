<?php
/**
 * GEO-аудит: клиент Яндекс.Карт (мобильный API отзывов).
 * Порт из приложения AI Reviews, упрощён под лид-магнит: читаем только первые
 * страницы (быстрый аудит), агрегаты и выборку отзывов. Без токена/подписи/капчи.
 * Эндпоинт: GET https://geointernal.mob.maps.yandex.net/v1/ugc/orgs/{id}/get-reviews
 */
namespace Geo;

class YandexClient
{
    const ENDPOINT   = 'https://geointernal.mob.maps.yandex.net/v1/ugc/orgs/%s/get-reviews';
    const PAGE_SIZE  = 50;
    const PAGE_PAUSE = 1;  // секунды между страницами
    const OFFSET_CAP = 600;

    // businessId из ссылки yandex.ru/maps/org/<name>/<id>/ — его и шлём в API.
    public static function extractOrgId($url)
    {
        if (preg_match('~/org/[^/]*/(\d+)~', $url, $m)) return $m[1];
        if (preg_match('~oid=(\d+)~', $url, $m)) return $m[1];
        if (preg_match('~(\d{6,})~', $url, $m)) return $m[1];
        return null;
    }

    // Запасное имя филиала из slug ссылки (мобильный API отзывов имя не отдаёт).
    public static function nameFromUrl($url)
    {
        if (preg_match('~/org/([^/]+)/~', $url, $m)) {
            $slug = str_replace(array('_', '-'), ' ', rawurldecode($m[1]));
            return function_exists('mb_convert_case') ? mb_convert_case($slug, MB_CASE_TITLE, 'UTF-8') : ucwords($slug);
        }
        return null;
    }

    // Собрать до $limit отзывов + агрегаты. Для аудита хватает первых 3-4 страниц.
    public function fetchReviews($businessId, $limit = 150)
    {
        $byId = array();
        $total = null; $official = null; $ratingsCount = null; $reviewCount = null; $aspects = null;
        $start = microtime(true);
        $maxDur = 40; // бюджет времени (shared-хостинг)

        $offset = 0;
        while ($offset < self::OFFSET_CAP && count($byId) < $limit) {
            if (microtime(true) - $start > $maxDur) break;
            $url = sprintf(self::ENDPOINT, rawurlencode($businessId)) . '?' . http_build_query(array(
                'limit'            => self::PAGE_SIZE,
                'offset'           => $offset,
                'ranking'          => 'by_date',
                'my_reactions'     => 'false',
                'filter_my_review' => 'false',
                'ratings'          => 'true',
                'translations'     => 'false',
                'lang'             => 'ru',
            ));
            $resp = $this->http($url);
            if ($resp === null) break;
            $data = json_decode($resp, true);
            if (!is_array($data)) break;

            if ($total === null) {
                $total = (int)(isset($data['TotalCount']) ? $data['TotalCount'] : (isset($data['Params']['Count']) ? $data['Params']['Count'] : 0));
                $official     = isset($data['Rating']['Value']) ? (float)$data['Rating']['Value'] : null;
                $ratingsCount = isset($data['Rating']['Count']) ? (int)$data['Rating']['Count'] : null;
                $reviewCount  = isset($data['ReviewCount']) ? (int)$data['ReviewCount'] : null;
                if (!empty($data['CategoryAspectsStats']) && is_array($data['CategoryAspectsStats'])) {
                    $aspects = array();
                    foreach ($data['CategoryAspectsStats'] as $a) {
                        if (empty($a['Key'])) continue;
                        $aspects[] = array(
                            'key'   => (string)$a['Key'],
                            'total' => (int)(isset($a['ReviewsCount']) ? $a['ReviewsCount'] : 0),
                            'pos'   => (int)(isset($a['PositiveReviewsCount']) ? $a['PositiveReviewsCount'] : 0),
                            'neg'   => (int)(isset($a['NegativeReviewsCount']) ? $a['NegativeReviewsCount'] : 0),
                            'neu'   => (int)(isset($a['NeutralReviewsCount']) ? $a['NeutralReviewsCount'] : 0),
                        );
                    }
                    usort($aspects, function ($x, $y) { return $y['total'] - $x['total']; });
                }
            }

            $reviews = isset($data['Reviews']) ? $data['Reviews'] : array();
            if (empty($reviews)) break;
            foreach ($reviews as $r) {
                $id = (string)(isset($r['ReviewId']) ? $r['ReviewId'] : '');
                if ($id === '' || isset($byId[$id])) continue;
                $byId[$id] = $this->normalize($r);
            }
            if (count($reviews) < self::PAGE_SIZE) break;
            $offset += self::PAGE_SIZE;
            sleep(self::PAGE_PAUSE);
        }

        return array(
            'total'         => $total !== null ? $total : count($byId),
            'rating'        => $official,
            'ratings_count' => $ratingsCount,
            'review_count'  => $reviewCount,
            'aspects'       => $aspects,
            'reviews'       => array_values($byId),
        );
    }

    private function normalize($r)
    {
        $reply = isset($r['BusinessComment']['Text']) ? $r['BusinessComment']['Text'] : null;
        if ($reply !== null && trim($reply) === '') $reply = null;

        $published = null;
        if (!empty($r['UpdatedTime'])) {
            $ts = strtotime($r['UpdatedTime']);
            if ($ts) $published = date('Y-m-d H:i:s', $ts);
        }
        $author = isset($r['Author']['Name']) ? $r['Author']['Name'] : null;
        if (!empty($r['IsAnonymous']) || $author === null || $author === '') $author = 'Аноним';

        $photos = array();
        if (!empty($r['Photos']) && is_array($r['Photos'])) {
            foreach ($r['Photos'] as $p) {
                if (empty($p['UrlTemplate'])) continue;
                $photos[] = str_replace('{size}', 'M', $p['UrlTemplate']);
                if (count($photos) >= 8) break;
            }
        }

        return array(
            'author'       => $author,
            'rating'       => isset($r['Rating']) ? (int)$r['Rating'] : null,
            'text'         => trim((string)(isset($r['Text']) ? $r['Text'] : '')),
            'org_reply'    => $reply !== null ? true : false,
            'published_at' => $published,
            'photos'       => $photos,
        );
    }

    private function http($url)
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_ENCODING       => 'gzip, deflate',
            CURLOPT_HTTPHEADER     => array('Accept-Encoding: gzip, deflate'),
            CURLOPT_TIMEOUT        => 25,
        ));
        $body = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        unset($ch);
        if ($body === false || $code >= 400) return null;
        return (string)$body;
    }
}
